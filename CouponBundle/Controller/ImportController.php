<?php

namespace MauticPlugin\CouponBundle\Controller;

use League\Csv\Reader;

use Mautic\CoreBundle\Controller\CommonController;
use MauticPlugin\CouponBundle\Form\Type\ImportType;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Filesystem\Filesystem;

class ImportController extends CommonController
{

    public function indexAction(Request $request): Response
    {

        $em = $this->getDoctrine()->getManager();

        if (!$this->security->isGranted('plugin:coupon:view')) {
            return $this->accessDenied();
        }

        $form = $this->createForm(ImportType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $csvFile = $form['csv_file']->getData();

            if ($csvFile) {

                try {

                    // Save CSV
                    $fs     = new Filesystem();
                    $csvDir = __DIR__ . '/../Resources/csv/';

                    if (!$fs->exists($csvDir)) {
                        $fs->mkdir($csvDir, 0755);
                    }

                    $timestamp    = (new \DateTime())->format('Ymd_His');
                    $originalName = $csvFile->getClientOriginalName();
                    $uniqueName   = $timestamp . '_' . $originalName;
                    $csvPath      = $csvDir . $uniqueName;

                    $fs->copy($csvFile->getPathname(), $csvPath, true);

                    // Read CSV 
                    $csv = Reader::createFromPath($csvPath, 'r');
                    $csv->setDelimiter(';');
                    $csv->setHeaderOffset(0);

                    $records = $csv->getRecords();

                    // Trim Header
                    $header = array_map('trim', $csv->getHeader());

                    $requiredColumns = ['coupon', 'category'];

                    foreach ($requiredColumns as $col) {
                        if (!in_array($col, $header)) {

                            $this->addFlash('error', sprintf('Remaining dataThe column "%s" is missing from the CSV file.', $col));
                            return $this->redirect($this->generateUrl('mautic_coupon_bundle_import_index'));

                        }
                    }

                    $batchSize = 100;
                    $batchData = [];
                    $importCount = 0;
                    $failedCount = 0;

                    foreach ($records as $i => $record) {

                        $couponCode   = trim($record['coupon'] ?? '');
                        $qrCode       = trim($record['qr_code'] ?? '');
                        $category     = trim($record['category'] ?? '');
                        $defaulttext  = trim($record['defaultText'] ?? trim($record['defaulttext'] ?? ''));
                        $status       = strtolower(trim($record['status'] ?? 'new'));

                        if (!in_array($status, ['new', 'sent', 'used'])) {
                            $status = 'new';
                        }

                         if (empty($couponCode)) {
                            $failedCount++;
                            continue;
                        }

                        $batchData[] = [
                            'coupon'      => $couponCode,
                            'qr_code'     => $qrCode,
                            'category'    => $category,
                            'defaultText' => $defaulttext,
                            'status'      => $status,
                            'timestamp'   => date('Y-m-d H:i:s'),
                        ];

                        $importCount++;

                        if (count($batchData) >= $batchSize) {

                            $this->insertBatch($em, $batchData);
                            $batchData = [];

                        }

                    }

                    // Remaining Data
                    if (count($batchData) > 0) {
                        $this->insertBatch($em, $batchData);
                    }

                    $this->addFlash('notice', sprintf(
                        'Import complete: %d successful, %d failed.',
                        $importCount,
                        $failedCount
                    ));

                    // Set status for the csv_coupon_import table
                    $status = 'completed';
                    if ($failedCount > 0 && $importCount > 0) {
                        $status = 'completed'; // partially successful
                    } elseif ($importCount === 0 && $failedCount > 0) {
                        $status = 'failed'; // completely failed
                    }

                    $conn = $em->getConnection();

                    $sql  = "INSERT INTO csv_coupon_import 
                        (filename, imported_by, import_date, total_records, successful_records, failed_records, status, log)
                        VALUES (:filename, :imported_by, :import_date, :total_records, :successful_records, :failed_records, :status, :log)";
                    $stmt = $conn->prepare($sql);

                    $logText = ($failedCount > 0 ? 'Some records could not be imported.' : 'All records successfully imported.');

                    $stmt->execute([
                        'filename'           => $uniqueName ?? $csvFile->getClientOriginalName(),
                        'imported_by'        => $this->getUser()->getUsername() ?? 'system',
                        'import_date'        => (new \DateTime())->format('Y-m-d H:i:s'),
                        'total_records'      => $importCount + $failedCount,
                        'successful_records' => $importCount,
                        'failed_records'     => $failedCount,
                        'status'             => $status,
                        'log'                => $logText,
                    ]);

                    // Redirect zurück
                    return $this->redirect($this->generateUrl('mautic_coupon_bundle_import_index'));

                } catch (\Exception $e) {

                    $this->addFlash('error', 'Fehler beim Import: ' . $e->getMessage());

                }
            }
        }

        return $this->delegateView([
            'viewParameters' => [
                'form' => $form->createView(),
                'tmpl' => $request->isXmlHttpRequest() ? $request->get('tmpl', 'index') : 'index',
            ],
            'contentTemplate' => '@Coupon/Import/index.html.twig',
            'passthroughVars' => [
                'activeLink' => '#mautic_coupon_bundle_import_index',
                'mauticContent' => 'couponImport',
                'route' => $this->generateUrl('mautic_coupon_bundle_import_index'),
            ],
        ]);

    }

    private function insertBatch($em, array $batchData)
    {

        $conn = $em->getConnection();
        $conn->beginTransaction();

        try {

            foreach ($batchData as $data) {
                $conn->insert('coupon', $data);
            }

            $conn->commit();

        } catch (\Exception $e) {

            $conn->rollBack();
            throw $e;

        }

    }

}
