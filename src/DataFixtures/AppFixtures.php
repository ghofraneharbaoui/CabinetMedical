<?php

namespace App\DataFixtures;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Entity\Specialty;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $now = new \DateTimeImmutable();

        // 1. Administrateur (données fictives, mot de passe de test uniquement)
        $admin = new User();
        $admin->setEmail('admin@medisecure.test')
            ->setFirstName('Admin')
            ->setLastName('MediSecure')
            ->setRoles(['ROLE_ADMIN'])
            ->setActive(true)
            ->setCreatedAt($now);
        $admin->setPassword($this->hasher->hashPassword($admin, 'Admin123!'));
        $manager->persist($admin);

        // 2. Patients
        $patientData = [
            ['patient1@medisecure.test', 'Camille', 'Martin', '0600000001'],
            ['patient2@medisecure.test', 'Lucas', 'Bernard', '0600000002'],
        ];

        $patients = [];
        foreach ($patientData as [$email, $firstName, $lastName, $phone]) {
            $patient = new User();
            $patient->setEmail($email)
                ->setFirstName($firstName)
                ->setLastName($lastName)
                ->setPhone($phone)
                ->setRoles(['ROLE_PATIENT'])
                ->setActive(true)
                ->setCreatedAt($now);
            $patient->setPassword($this->hasher->hashPassword($patient, 'Patient123!'));
            $manager->persist($patient);
            $patients[] = $patient;
        }

        // 3. Spécialités
        $specialtyData = [
            'Médecine générale' => 'Suivi de santé, prévention et premier recours.',
            'Cardiologie' => 'Maladies du coeur et des vaisseaux.',
            'Dermatologie' => 'Maladies de la peau, des cheveux et des ongles.',
            'Pédiatrie' => 'Santé des nourrissons, des enfants et des adolescents.',
            'Ophtalmologie' => 'Santé des yeux et de la vision.',
        ];

        $specialties = [];
        foreach ($specialtyData as $name => $description) {
            $specialty = new Specialty();
            $specialty->setName($name)
                ->setDescription($description)
                ->setCreatedAt($now);
            $manager->persist($specialty);
            $specialties[$name] = $specialty;
        }

        // 4. Médecins
        $doctorData = [
            ['Claire', 'Dubois', 'Médecine générale'],
            ['Paul', 'Lefèvre', 'Médecine générale'],
            ['Marc', 'Girard', 'Cardiologie'],
            ['Julie', 'Moreau', 'Cardiologie'],
            ['Anne', 'Roux', 'Dermatologie'],
            ['Thomas', 'Fournier', 'Pédiatrie'],
            ['Sophie', 'Petit', 'Pédiatrie'],
            ['Hugo', 'Lambert', 'Ophtalmologie'],
        ];

        $doctors = [];
        foreach ($doctorData as $i => [$firstName, $lastName, $specialtyName]) {
            $doctor = new Doctor();
            $doctor->setFirstName($firstName)
                ->setLastName($lastName)
                ->setEmail(sprintf('doctor%d@medisecure.test', $i + 1))
                ->setPhone(sprintf('010000000%d', $i + 1))
                ->setDescription(sprintf('Dr %s %s, %s.', $firstName, $lastName, $specialtyName))
                ->setAddress('12 rue de la Santé')
                ->setConsultationStartTime(new \DateTimeImmutable('09:00'))
                ->setConsultationEndTime(new \DateTimeImmutable('17:00'))
                ->setSlotMinutes(30)
                ->setSpecialty($specialties[$specialtyName])
                ->setCreatedAt($now);
            $manager->persist($doctor);
            $doctors[] = $doctor;
        }

        // On enregistre d'abord les médecins : on a besoin de leur id
        // pour fabriquer la valeur "activeSlot" des rendez-vous.
        $manager->flush();

        // 5. Rendez-vous
        // [index du médecin, patient, date, heure, statut, motif]
        $appointmentData = [
            [0, $patients[0], '+2 days', '09:00', 'PENDING', 'Consultation de contrôle'],
            [2, $patients[0], '+5 days', '10:30', 'CONFIRMED', 'Gêne thoracique légère'],
            [4, $patients[1], '+3 days', '14:00', 'PENDING', 'Bouton à surveiller'],
            [5, $patients[1], '-10 days', '11:00', 'COMPLETED', 'Vaccin de rappel'],
            [7, $patients[0], '+7 days', '15:30', 'CANCELLED', 'Contrôle de la vue'],
        ];

        foreach ($appointmentData as [$doctorIndex, $patient, $when, $time, $status, $reason]) {
            $doctor = $doctors[$doctorIndex];
            $date = (new \DateTimeImmutable($when))->setTime(0, 0);
            $start = new \DateTimeImmutable($time);
            $end = $start->modify(sprintf('+%d minutes', $doctor->getSlotMinutes()));

            // Un rendez-vous annulé ou refusé libère son créneau : activeSlot reste NULL.
            $activeSlot = in_array($status, ['CANCELLED', 'REFUSED'], true)
                ? null
                : sprintf('%d-%s-%s', $doctor->getId(), $date->format('Y-m-d'), $start->format('Hi'));

            $appointment = new Appointment();
            $appointment->setPatient($patient)
                ->setDoctor($doctor)
                ->setAppointmentDate($date)
                ->setStartTime($start)
                ->setEndTime($end)
                ->setReason($reason)
                ->setStatus($status)
                ->setActiveSlot($activeSlot)
                ->setCreatedAt($now);
            $manager->persist($appointment);
        }

        $manager->flush();
    }
}