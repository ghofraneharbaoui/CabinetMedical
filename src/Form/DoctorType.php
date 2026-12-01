<?php

namespace App\Form;

use App\Entity\Doctor;
use App\Entity\Specialty;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Range;

class DoctorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'Prénom'])
            ->add('lastName', TextType::class, ['label' => 'Nom'])
            ->add('email', EmailType::class)
            ->add('phone', TextType::class, ['label' => 'Téléphone', 'required' => false])
            ->add('description', TextareaType::class, ['required' => false])
            ->add('address', TextType::class, ['label' => 'Adresse', 'required' => false])
            ->add('specialty', EntityType::class, ['class' => Specialty::class, 'choice_label' => 'name', 'label' => 'Spécialité'])
            ->add('consultationStartTime', TimeType::class, ['widget' => 'single_text', 'label' => 'Début des consultations', 'input' => 'datetime_immutable'])
            ->add('consultationEndTime', TimeType::class, ['widget' => 'single_text', 'label' => 'Fin des consultations', 'input' => 'datetime_immutable'])
            ->add('slotMinutes', IntegerType::class, ['label' => 'Durée d’un créneau (minutes)', 'constraints' => [new Range(min: 10, max: 120)]])
            ->add('photoFile', FileType::class, [
                'label' => 'Photo (JPG ou PNG, 2 Mo max)',
                'mapped' => false,
                'required' => false,
                'constraints' => [new File(maxSize: '2M', mimeTypes: ['image/jpeg', 'image/png'], mimeTypesMessage: 'JPG ou PNG uniquement.')],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Doctor::class]);
    }
}