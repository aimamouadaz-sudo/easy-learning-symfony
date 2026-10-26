<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Course;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use App\Entity\Level;
use Vich\UploaderBundle\Form\Type\VichImageType;
use Vich\UploaderBundle\Form\Type\VichFileType;
use Symfony\Component\Validator\Constraints as Assert;

class CourseType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre de la formation',
                'required' => true,
            ])

            ->add('price', IntegerType::class, [
                'label' => 'Prix (€)',
                'required' => true,
            ])

            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => true,
                'attr' => [
                    'rows' => 5,
                ],
            ])
            ->add('fullDescription', TextareaType::class, [
                'label' => 'Description complète',
                'required' => false,
                'attr' => [
                    'rows' => 10,
                    'placeholder' => 'Décrivez le contenu de la formation en détail...',
                ],
            ])

            ->add('duration', IntegerType::class, [
                'label' => 'Durée (heures)',
                'required' => false,
            ])

            ->add('category', EntityType::class, [
                'class' => Category::class,
                'choice_label' => 'name',
                'label' => 'Catégorie',
                'placeholder' => 'Choisir une catégorie',
                'required' => false,
            ])
            ->add('level', EntityType::class, [
                'class' => Level::class,
                'choice_label' => 'name',
                'label' => 'Niveau',
                'placeholder' => 'Choisir un niveau',
                'required' => false,
            ])
            ->add('imageFile', VichImageType::class, [
                'label' => 'Image de la formation',
                'required' => false,
                'allow_delete' => true,
                'download_uri' => false,
                'image_uri' => true,
            ])->add('programFile', VichFileType::class, [
                'label' => 'Programme de la formation (PDF)',
                'required' => false,
                'allow_delete' => true,
                'download_uri' => false,
            ])->add('programFile', VichFileType::class, [
                'label' => 'Programme de la formation (PDF - maximum 2 MB)',
                'required' => false,
                'allow_delete' => true,
                'download_uri' => false,
                'constraints' => [
                    new Assert\File(
                        maxSize: '2M',
                        maxSizeMessage: 'Le fichier est trop volumineux. La taille maximale autorisée est de 2 MB.'
                    ),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Course::class,
        ]);
    }
}
