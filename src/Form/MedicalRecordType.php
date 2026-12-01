<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

class MedicalRecordType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre', 'constraints' => [new NotBlank(), new Length(max: 150)]])
            ->add('file', FileType::class, [
                'label' => 'Document (PDF, JPG ou PNG, 5 Mo max)',
                'mapped' => false,
                'constraints' => [
                    new NotBlank(message: 'Choisissez un fichier.'),
                    new File(maxSize: '5M', mimeTypes: ['application/pdf', 'image/jpeg', 'image/png'], mimeTypesMessage: 'Formats acceptés : PDF, JPG, PNG.'),
                ],
            ]);
    }
}