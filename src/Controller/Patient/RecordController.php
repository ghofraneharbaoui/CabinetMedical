<?php

namespace App\Controller\Patient;

use App\Entity\MedicalRecord;
use App\Entity\User;
use App\Form\MedicalRecordType;
use App\Repository\MedicalRecordRepository;
use App\Security\Voter\MedicalRecordVoter;
use App\Service\AuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class RecordController extends AbstractController
{
    public function __construct(#[Autowire('%kernel.project_dir%/var/uploads')] private string $uploadDir)
    {
    }

    #[Route('/patient/documents', name: 'app_record_index', methods: ['GET', 'POST'])]
    public function index(Request $request, MedicalRecordRepository $repo, EntityManagerInterface $em, AuditLogger $audit): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $form = $this->createForm(MedicalRecordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('file')->getData();
            $original = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file->getClientOriginalName()));
            $mime = (string) $file->getMimeType();
            $size = (int) $file->getSize();
            $stored = bin2hex(random_bytes(16)) . '.' . $file->guessExtension(); // nom aléatoire
            $file->move($this->uploadDir, $stored);                              // hors de public/

            $record = (new MedicalRecord())
                ->setPatient($user)
                ->setTitle((string) $form->get('title')->getData())
                ->setOriginalName($original)
                ->setStoredName($stored)
                ->setMimeType($mime)
                ->setFileSize($size)
                ->setUploadedAt(new \DateTimeImmutable());
            $em->persist($record);
            $em->flush();

            $audit->log('RECORD_UPLOAD', $user, 'MedicalRecord', $record->getId());
            $this->addFlash('success', 'Document enregistré.');

            return $this->redirectToRoute('app_record_index');
        }

        return $this->render('record/index.html.twig', [
            'form' => $form,
            'records' => $repo->findBy(['patient' => $user], ['uploadedAt' => 'DESC']),
        ]);
    }

    #[Route('/patient/documents/{id}/telecharger', name: 'app_record_download', requirements: ['id' => '\d+'])]
    #[IsGranted(MedicalRecordVoter::VIEW, subject: 'record')]
    public function download(MedicalRecord $record, AuditLogger $audit): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $audit->log('RECORD_DOWNLOAD', $user, 'MedicalRecord', $record->getId());

        return $this->file($this->uploadDir . '/' . $record->getStoredName(), $record->getOriginalName());
    }
}