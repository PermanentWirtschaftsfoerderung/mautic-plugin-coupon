<?php

namespace MauticPlugin\CouponBundle\EventListener;

use Mautic\CampaignBundle\CampaignEvents;
use Mautic\CampaignBundle\Event\CampaignBuilderEvent;
use Mautic\CampaignBundle\Event\CampaignExecutionEvent;

use Mautic\PluginBundle\Helper\IntegrationHelper;
use Mautic\PluginBundle\PluginEvents;
use Mautic\PluginBundle\Event\PluginInstallEvent;

use MauticPlugin\CouponBundle\CouponEvents;
use MauticPlugin\CouponBundle\Entity\CustomObject;
use MauticPlugin\CouponBundle\Form\CampaignForm;

use Mautic\EmailBundle\Model\EmailModel;
use Mautic\EmailBundle\Entity\Email;
use Mautic\LeadBundle\Entity\LeadField;

use Doctrine\ORM\EntityManager;
use Mautic\LeadBundle\Entity\CompanyLead;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\LabelAlignment;
use Endroid\QrCode\Label\Font\OpenSans;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class CouponSubscriber implements EventSubscriberInterface
{

    private $entityManager;
    private $customObject;
    private $helper;
    private $emailModel;

    public function __construct(EntityManager $em, IntegrationHelper $helper, EmailModel $emailModel)
    {

        $this->entityManager  = $em;
        $this->helper         = $helper;
        $this->emailModel     = $emailModel;

        $this->customObject   = new CustomObject(
            '',
            '',
            '',
        );

    }
    
    public static function getSubscribedEvents()
    {
        return [
            PluginEvents::ON_PLUGIN_INSTALL       => ['onPluginInstall', 0],
            CampaignEvents::CAMPAIGN_ON_BUILD     => ['onCampaignBuild', 0],
            CouponEvents::ON_CAMPAIGN_SEND_COUPON => ['onCampaignSendCoupon', 0]
        ];
    }

    // Generate new Tabelle and CustomFields
    public function onPluginInstall(PluginInstallEvent $event): void
    {

        $connection = $this->entityManager->getConnection();
        $schemaManager = $connection->createSchemaManager();
        
        $tables = [
            'csv_coupon_import' => "
                CREATE TABLE csv_coupon_import (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    filename VARCHAR(255) NOT NULL,
                    imported_by VARCHAR(100) DEFAULT NULL,
                    import_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    total_records INT DEFAULT 0,
                    successful_records INT DEFAULT 0,
                    failed_records INT DEFAULT 0,
                    status ENUM('pending','running','completed','failed') NOT NULL DEFAULT 'pending',
                    log TEXT DEFAULT NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ",
            'coupon' => "
                CREATE TABLE coupon (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    qr_code LONGBLOB DEFAULT NULL,
                    coupon VARCHAR(255) NOT NULL,
                    defaultText VARCHAR(255) DEFAULT NULL,
                    categorie VARCHAR(100),
                    status ENUM('new',‘sent’,'used') NOT NULL DEFAULT 'new',
                    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_status (status),
                    INDEX idx_kategorie (kategorie)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            "
        ];

        foreach ($tables as $tableName => $sql) {
            if (!$schemaManager->tablesExist([$tableName])) {

                try {

                    $connection->executeStatement($sql);
                    error_log("Table $tableName successfully created");

                } catch (\Exception $e) {

                    error_log("Error creating table $tableName: " . $e->getMessage());
                    throw $e;

                }
            }
        }

        // Add customfield=coupon
        $leadFieldRepo = $this->entityManager->getRepository(LeadField::class);
        $existingField = $leadFieldRepo->findOneBy(['alias' => 'coupon']);

        if (!$existingField) {

            $leadField = new LeadField();

            $leadField->setLabel('coupon');
            $leadField->setAlias('coupon');
            $leadField->setType('html'); 
            $leadField->setGroup('core'); 
            $leadField->setIsPublished(true);
            $leadField->setIsRequired(false);
            $leadField->setDefaultValue(null);
            $leadField->setIsVisible(true);
            $leadField->setIsShortVisible(false);
            $leadField->setIsListable(true);

            $this->entityManager->persist($leadField);
            $this->entityManager->flush();

            error_log("Custom field 'coupon' successfully created in lead_fields.");

        } else {

            error_log("Custom field 'coupon' already exists. Skipped creation.");

        }

        // Add customfield=coupon_text
        $leadFieldRepo = $this->entityManager->getRepository(LeadField::class);
        $existingField = $leadFieldRepo->findOneBy(['alias' => 'coupon_text']);

        if (!$existingField) {

            $leadField = new LeadField();

            $leadField->setLabel('coupon_text');
            $leadField->setAlias('coupon_text');
            $leadField->setType('text');  
            $leadField->setGroup('core');
            $leadField->setIsPublished(true);
            $leadField->setIsRequired(false);
            $leadField->setDefaultValue(null);
            $leadField->setIsVisible(true);
            $leadField->setIsShortVisible(false);
            $leadField->setIsListable(true);

            $this->entityManager->persist($leadField);
            $this->entityManager->flush();

            error_log("Custom field 'coupon_text' successfully created in lead_fields.");

        } else {

            error_log("Custom field 'coupon_text' already exists. Skipped creation.");

        }

    }

    public function onCampaignBuild(CampaignBuilderEvent $event)
    {

        $customObject = $this->customObject;

        $event->addAction(
            'post.campaign.send_coupon',
            [
                'label'           => 'Couponing',
                'eventName'       => CouponEvents::ON_CAMPAIGN_SEND_COUPON,
                'description'     => 'Send Couponing',
                'formType'        => CampaignForm::class,
                'formTypeOptions' => ['customObject' => $customObject],
            ]
        );

    }

    public function onCampaignSendCoupon(CampaignExecutionEvent $event)
    {

        // Extract data from the existing CustomObject
        $eventData = $event->getEvent();
        $eventData = $eventData['properties'];

        // Query customer data
        $leadData = $event->getLeadFields();

        // Company data
        $lead      = $event->getLead();
        $repo      = $this->entityManager->getRepository(CompanyLead::class);
        $companies = $repo->getCompaniesByLeadId($lead->getId());

        // Validation
        $requiredFields = [
            $leadData['email'],
            $eventData['coupon'],
            $eventData['email'],
        ];
        
        foreach( $requiredFields as $field ){
            if( empty($field) ){

                $data = [
                    "error"     => "Missing variable",
                    "company"   => $companies,
                    "eventData" => $eventData,
                    "leadData"  => $leadData
                ];

                $this->sendWebhook($data);

                $event->setResult(false);
                return false;

            }
        }

        // In the transaction, the content from the campaign should be loaded, the email content should be dynamically replaced, and then the finished email should be sent.
        try {

            // Create the connection
            $conn = $this->entityManager->getConnection();

            // Start transaction
            $conn->beginTransaction();

            // Select coupon
            $coupon = $conn->fetchAssociative("
                SELECT * FROM coupon 
                WHERE category = :category AND status = 'new'
                ORDER BY id ASC
                LIMIT 1
                FOR UPDATE
            ", ['category' => $eventData['coupon']]);

            // check coupon available
            if (!$coupon) {

                $defaultText = $eventData['defaultText'] ?? null;

                if (!empty($defaultText)) {

                    // If no coupon is available but default text exists in EventData, this should be displayed.
                    $coupon = [
                        'id'     => null,
                        'coupon' => $defaultText,
                    ];

                } else {

                    // No coupon or default text available, cancel shipment
                    $conn->rollBack();
                    $event->setResult(false);
                    return;

                }
            }

            // Get E-Mail
            $emailEntity = $this->entityManager->getRepository(Email::class)->find($eventData['email']);

            if (!$emailEntity) {

                $conn->rollBack();
                $event->setResult(false);
                return;

            }

            // Generate QR-Code
            $builder = new Builder(
                writer: new PngWriter(),
                writerOptions: [],
                validateResult: false,
                data: $coupon['coupon'],
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::High,
                size: $eventData['qrSize'],
                margin: 10,
                roundBlockSizeMode: RoundBlockSizeMode::Margin
            );

            /*
                // Text is now displayed separately
                labelText: $coupon['coupon'],
                labelFont: new OpenSans(20),
                labelAlignment: LabelAlignment::Center

            */

            $result   = $builder->build();
            $qrBase64 = base64_encode($result->getString());

            $qrImageTag = '<img src="data:image/png;base64,' . $qrBase64 . '" alt="QR-Code" />';

            // Save QR-Codes local
            if( $eventData['saveLocal'] == true ){
                $result->saveToFile(__DIR__.'/../Assets/qrcodes/' . $coupon['coupon'] . '.png');
            }

            // Change the placdeholder
            $leadData['coupon'] = $qrImageTag;

            // Add coupon_text placeholder (plain text)
            $leadData['coupon_text'] = $coupon['coupon'];

            // Send the E-Mail
            $sent = $this->emailModel->sendEmail(
                $emailEntity,
                $leadData,
            );

            // Only if email was sent successfully AND coupon comes from DB → set new status
            if( $sent && !empty($coupon['id']) ){
                $conn->update('coupon', ['status' => 'sent'], ['id' => $coupon['id']]);
            }

            $conn->commit();


        } catch ( \Exception $e ) {

            $conn->rollBack();
            $event->setResult(false);
            throw $e;

        }

    }

}
