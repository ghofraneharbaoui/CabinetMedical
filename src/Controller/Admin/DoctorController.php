<?php

namespace App\Controller\Admin;

use App\Entity\Doctor;
use App\Entity\User;
use App\Form\DoctorType;
use App\Repository\DoctorRepository;
use App\Service\AuditLogger;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/doctor')]
final class DoctorController extends AbstractController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/doctors')] private string $photoDir,
        private AuditLogger $audit,
    ) {
    }

    #[Route('', name: 'app_admin_doctor_index', methods: ['GET'])]
    public function index(DoctorRepository $repo): Response
    {
        return $this->render('admin/doctor/index.html.twig', ['doctors' => $repo->findBy([], ['lastName' => 'ASC'])]);
    }

    #[Route('/new', name: 'app_admin_doctor_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $doctor = new Doctor();
        $form = $this->createForm(DoctorType::class, $doctor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->savePhoto($form, $doctor);
            $em->persist($doctor);
            $em->flush();
            $this->log('DOCTOR_CREATE', $doctor);
            $this->addFlash('success', 'Médecin ajouté.');

            return $this->redirectToRoute('app_admin_doctor_index');
        }

        return $this->render('admin/doctor/form.html.twig', ['form' => $form, 'title' => 'Nouveau médecin']);
    }

    #[Route('/{id}/edit', name: 'app_admin_doctor_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Doctor $doctor, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(DoctorType::class, $doctor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->savePhoto($form, $doctor);
            $em->flush();
            $this->log('DOCTOR_UPDATE', $doctor);
            $this->addFlash('success', 'Médecin modifié.');

            return $this->redirectToRoute('app_admin_doctor_index');
        }

        return $this->render('admin/doctor/form.html.twig', ['form' => $form, 'title' => 'Modifier le médecin']);
    }

    #[Route('/{id}/delete', name: 'app_admin_doctor_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Doctor $doctor, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $doctor->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $id = $doctor->getId();
        try {
            $em->remove($doctor);
            $em->flush();
            $this->audit->log('DOCTOR_DELETE', $this->admin(), 'Doctor', $id);
            $this->addFlash('success', 'Médecin supprimé.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('danger', 'Suppression impossible : ce médecin a des rendez-vous.');
        }

        return $this->redirectToRoute('app_admin_doctor_index');
    }

    private function savePhoto(FormInterface $form, Doctor $doctor): void
    {
        $file = $form->get('photoFile')->getData();
        if ($file) {
            $name = bin2hex(random_bytes(16)) . '.' . $file->guessExtension();
            $file->move($this->photoDir, $name);
            $doctor->setPhoto($name);
        }
    }

    private function log(string $action, Doctor $doctor): void
    {
        $this->audit->log($action, $this->admin(), 'Doctor', $doctor->getId());
    }

    private function admin(): User
    {
        /** @var User $user */
        $user = $this->getUser();

        return $user;
    }
}