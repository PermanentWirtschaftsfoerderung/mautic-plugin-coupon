<?php

namespace MauticPlugin\CouponBundle\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;

use Symfony\Component\Routing\RouterInterface;
use Doctrine\ORM\EntityManagerInterface;

class CampaignForm extends AbstractType
{
    public function __construct(
        private RouterInterface $router,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options)
    {

        // Create the Form for Coupouning
        $optionsCoupons = $this->getCouponCategories();
        $optionsEmails  = $this->getEmails();

        $builder
            ->add(
                'coupon',
                ChoiceType::class,
                [
                    'label'      => 'Coupon',
                    'label_attr' => ['class' => 'control-label'],
                    'attr'       => [
                        'class'   => 'form-control',
                        'tooltip' => 'Select a Coupon-Group.',
                    ],
                    'choices'     => $optionsCoupons,
                    'placeholder' => '',
                    'required'    => true,
                ]
            )
            ->add(
                'email',
                ChoiceType::class,
                [
                    'label'      => 'E-Mail',
                    'label_attr' => ['class' => 'control-label'],
                    'attr'       => [
                        'class'   => 'form-control',
                        'tooltip' => 'Select an email template.',
                    ],
                    'choices'     => $optionsEmails,
                    'placeholder' => 'Select an email...',
                    'required'    => true,
                ]
            )
             ->add(
                'qrSize',
                IntegerType::class,
                [
                    'label'      => 'QR-Code Size in PX',
                    'label_attr' => ['class' => 'control-label'],
                    'attr'       => [
                        'class'   => 'form-control',
                        'tooltip' => 'The size of the generated QR code in pixels (e.g. 300). The default is 200.',
                        'min'     => 100,
                        'max'     => 1000,
                    ],
                    'required'   => false,
                ]
            )
            ->add(
                'defaultText',
                TextType::class,
                [
                    'label'      => 'Alternative Text',
                    'label_attr' => ['class' => 'control-label'],
                    'attr'       => [
                        'class'   => 'form-control',
                        'tooltip' => 'An alternative text if no coupon is available. If this column is empty and no coupons are available, no email will be sent.',
                    ],
                    'required'    => false,
                ]
            )
             ->add(
                'saveLocal',
                CheckboxType::class,
                [
                    'label'      => 'The QR codes should also be stored locally.',
                    'label_attr' => ['class' => 'control-label'],
                    'required'   => false,
                ]
            );
    }

    /**
     * Get all coupon categories directly from the database via DBAL.
     */
    private function getCouponCategories(): array
    {

        try {

            // Get connection
            $connection = $this->entityManager->getConnection();

            // Choice the tabelle
            $tableName = $connection->quoteIdentifier('coupon'); 

            // SQL: Distinct Category-Field
            $sql = "SELECT DISTINCT c.category 
                    FROM $tableName c 
                    WHERE c.category IS NOT NULL AND c.category != '' 
                    ORDER BY c.category ASC";

            // Execute query
            $stmt = $connection->executeQuery($sql);
            $categories = $stmt->fetchAllAssociative();

            // Format array for ChoiceType (Label => Value)
            $options = [];
            foreach ($categories as $category) {

                $categoryName = $category['category'];
                $options[$categoryName] = $categoryName;

            }

            return $options;

        } catch ( \Exception $e ) {
            
            return [];

        }
    }

     // Get all emails directly from the database via DBAL.
    private function getEmails(): array
    {

        try {

            // Get connection
            $connection = $this->entityManager->getConnection();

            // SQL: Select all published emails
            $sql = "SELECT e.id, e.name, e.subject 
                    FROM emails e 
                    WHERE e.is_published = 1
                    ORDER BY e.name ASC";

            // Execute query
            $stmt   = $connection->executeQuery($sql);
            $emails = $stmt->fetchAllAssociative();

            // Format array for ChoiceType (Label => Value)
            $options = [];
            foreach ($emails as $email) {

                $label = $email['name'];
                if (!empty($email['subject'])) {

                    $label .= ' (' . $email['subject'] . ')';

                }

                // Value: ID
                $options[$label] = (int)$email['id'];

            }

            return $options;

        } catch ( \Exception $e ) {
            
            return [];

        }

    }


    public function configureOptions(OptionsResolver $resolver)
    {
        $resolver->setDefaults([
            'customObject' => null,
        ]);
    }

}

?>