<?php

namespace App\Command;

use App\Entity\Authority;
use App\Entity\Beneficiary;
use App\Entity\BusinessSector;
use App\Entity\City;
use App\Entity\Contact;
use App\Entity\Country;
use App\Entity\EducationType;
use App\Entity\GeographicRegion;
use App\Entity\Instrument;
use App\Entity\Language;
use App\Entity\Location;
use App\Entity\Program;
use App\Entity\Project;
use App\Entity\ProjectType;
use App\Entity\State;
use App\Entity\Stint;
use App\Entity\Tag;
use App\Entity\Topic;
use App\Service\CircularEconomyProjectService;
use App\Service\ContactGroupService;
use App\Service\ContactService;
use App\Service\EducationService;
use App\Service\EmploymentService;
use App\Service\EventCollectionService;
use App\Service\EventService;
use App\Service\FinancialSupportService;
use App\Service\JobService;
use App\Service\PostService;
use App\Service\ProjectCollectionService;
use App\Service\ProjectService;
use App\Service\PublicationService;
use App\Service\RegionService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Fills a development database with realistic test data for all modules.
 * Content is created through the same services the API uses, so the data passes the regular validation and mapping.
 */
#[AsCommand(name: 'app:test-data', description: 'Generate test data for development (not available in prod).')]
class TestDataCommand extends Command
{
    private array $terms = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProjectService $projectService,
        private readonly EventService $eventService,
        private readonly EducationService $educationService,
        private readonly JobService $jobService,
        private readonly PostService $postService,
        private readonly PublicationService $publicationService,
        private readonly RegionService $regionService,
        private readonly FinancialSupportService $financialSupportService,
        private readonly CircularEconomyProjectService $circularEconomyProjectService,
        private readonly ContactService $contactService,
        private readonly ContactGroupService $contactGroupService,
        private readonly EmploymentService $employmentService,
        private readonly ProjectCollectionService $projectCollectionService,
        private readonly EventCollectionService $eventCollectionService,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Create content even if projects already exist (adds duplicates).');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->environment === 'prod') {
            $io->error('Test data must not be generated in the prod environment.');
            return Command::FAILURE;
        }

        if (!$input->getOption('force') && $this->em->getRepository(Project::class)->count([]) > 0) {
            $io->warning('The database already contains projects. Use --force to add test data anyway.');
            return Command::FAILURE;
        }

        mt_srand(4711);

        $this->createTaxonomies();
        $io->writeln('Taxonomies created.');

        $contacts = $this->createContacts();
        $io->writeln(sprintf('%d contacts, employments and contact groups created.', count($contacts)));

        $counts = [
            'Projects' => $this->createProjects($contacts),
            'Events' => $this->createEvents(),
            'Educations' => $this->createEducations(),
            'Jobs' => $this->createJobs(),
            'Posts' => $this->createPosts(),
            'Publications' => $this->createPublications(),
            'Regions' => $this->createRegions($contacts),
            'Financial supports' => $this->createFinancialSupports(),
            'Circular economy projects' => $this->createCircularEconomyProjects(),
            'Collections' => $this->createCollections(),
        ];

        $io->table(['Module', 'Created'], array_map(null, array_keys($counts), array_values($counts)));
        $io->success('Test data generated.');

        return Command::SUCCESS;
    }

    private function createTaxonomies(): void
    {
        $states = [
            'BE' => 'Bern', 'ZH' => 'Zürich', 'LU' => 'Luzern', 'VS' => 'Wallis', 'GR' => 'Graubünden',
            'TI' => 'Tessin', 'VD' => 'Waadt', 'SG' => 'St. Gallen', 'JU' => 'Jura', 'FR' => 'Freiburg',
        ];
        foreach ($states as $code => $name) {
            $this->term(State::class, $name, null, fn (State $s) => $s->setCode($code));
        }

        foreach (['Schweiz', 'Deutschland', 'Frankreich', 'Italien', 'Österreich'] as $name) {
            $this->term(Country::class, $name);
        }

        foreach ([
            ['NRP', 'Neue Regionalpolitik', 'https://www.seco.admin.ch'],
            ['Interreg', 'Interreg Europa', 'https://www.interreg.ch'],
            ['PHR', 'Programm Handelsregister', null],
            ['Modellvorhaben', 'Modellvorhaben Nachhaltige Raumentwicklung', 'https://www.are.admin.ch'],
        ] as [$name, $longName, $url]) {
            $this->term(Program::class, $name, null, fn (Program $p) => $p->setLongName($longName)->setUrl($url));
        }

        foreach (['Landwirtschaft', 'Tourismus', 'Industrie', 'Dienstleistungen', 'Bildung'] as $name) {
            $this->term(BusinessSector::class, $name);
        }

        $topics = ['Tourismus', 'Innovation', 'Digitalisierung', 'Energie', 'Mobilität', 'Bildung', 'Kultur', 'Landwirtschaft'];
        foreach (['project', 'event', 'contact', 'publication', 'post', 'financial-support', 'circularEconomyProject'] as $context) {
            foreach ($topics as $name) {
                $this->term(Topic::class, $name, $context);
            }
        }

        foreach (['project', 'financial-support', 'publication', 'circularEconomyProject'] as $context) {
            foreach (['Berggebiet', 'Ländlicher Raum', 'Agglomeration', 'Grenzregion'] as $name) {
                $this->term(GeographicRegion::class, $name, $context);
            }
        }

        foreach (['project', 'financial-support', 'circularEconomyProject'] as $context) {
            foreach (['À-fonds-perdu-Beitrag', 'Darlehen', 'Steuererleichterung'] as $name) {
                $this->term(Instrument::class, $name, $context);
            }
        }

        foreach (['event', 'education', 'contact', 'publication'] as $context) {
            foreach (['de' => 'Deutsch', 'fr' => 'Französisch', 'it' => 'Italienisch', 'en' => 'Englisch'] as $code => $name) {
                $this->term(Language::class, $name, $context, fn (Language $l) => $l->setCode($code));
            }
        }

        foreach (['event', 'education', 'job'] as $context) {
            foreach (['Bern', 'Zürich', 'Luzern', 'Lausanne', 'Bellinzona', 'Online'] as $name) {
                $this->term(Location::class, $name, $context);
            }
        }

        foreach (['project', 'region'] as $context) {
            foreach (['Leuchtturmprojekt', 'Wertschöpfung', 'Kooperation', 'Nachhaltigkeit'] as $name) {
                $this->term(Tag::class, $name, $context);
            }
        }

        // tag groups of exemplary circular economy projects
        foreach ([
            'hierarchy' => ['Gemeinde', 'Region', 'Kanton'],
            'topic' => ['Bau', 'Lebensmittel', 'Textilien'],
            'action' => ['Wiederverwendung', 'Reparatur', 'Recycling'],
            'policy' => ['Raumplanung', 'Wirtschaftsförderung', 'Umweltpolitik'],
            'actor' => ['Unternehmen', 'Verwaltung', 'Zivilgesellschaft'],
        ] as $group => $names) {
            foreach ($names as $name) {
                $this->term(Tag::class, $name, 'circularEconomyProject:'.$group);
            }
        }

        foreach (['SECO', 'Kanton', 'Gemeinde', 'Stiftung'] as $name) {
            $this->term(Authority::class, $name, 'financial-support', fn (Authority $a) => $a->setIsStateSupported($name !== 'Stiftung'));
        }
        foreach (['KMU', 'Gemeinden', 'Vereine', 'Regionen'] as $name) {
            $this->term(Beneficiary::class, $name, 'financial-support');
        }
        foreach (['Infrastruktur', 'Innovationsprojekt', 'Studie'] as $name) {
            $this->term(ProjectType::class, $name, 'financial-support');
        }
        foreach (['Kurs', 'Lehrgang', 'Weiterbildung (CAS)'] as $name) {
            $this->term(EducationType::class, $name, 'education');
        }
        foreach (['Vollzeit', 'Teilzeit', 'Praktikum'] as $name) {
            $this->term(Stint::class, $name, 'job');
        }

        foreach ([
            ['3000', 'Bern', '351', 'Bern'], ['8001', 'Zürich', '261', 'Zürich'], ['6003', 'Luzern', '1061', 'Luzern'],
            ['3900', 'Brig-Glis', '6002', 'Wallis'], ['7000', 'Chur', '3901', 'Graubünden'], ['6500', 'Bellinzona', '5002', 'Tessin'],
            ['1003', 'Lausanne', '5586', 'Waadt'], ['9000', 'St. Gallen', '3203', 'St. Gallen'], ['2800', 'Delémont', '6711', 'Jura'],
        ] as [$zip, $name, $number, $state]) {
            $this->term(City::class, $name, 'region', fn (City $c) => $c->setZipCode($zip)->setMunicipalNumber($number)
                ->setState($this->terms[State::class][$state.'|']));
        }

        $this->em->flush();
    }

    /**
     * Finds or creates a taxonomy entry, so the command can be run more than once.
     */
    private function term(string $class, string $name, ?string $context = null, ?callable $configure = null): object
    {
        $criteria = ['name' => $name];
        if ($context !== null) {
            $criteria['context'] = $context;
        }

        $entity = $this->em->getRepository($class)->findOneBy($criteria);

        if (!$entity) {
            $entity = new $class();
            $entity->setName($name)
                ->setIsPublic(true)
                ->setCreatedAt(new \DateTime())
                ->setSynonyms([])
                ->setTranslations(['fr' => ['name' => $name], 'it' => ['name' => $name]]);
            if ($context !== null) {
                $entity->setContext($context);
            }
            if ($configure) {
                $configure($entity);
            }
            $this->em->persist($entity);
        }

        return $this->terms[$class][$name.'|'.$context] = $entity;
    }

    /**
     * Returns references ({id, name}) to random taxonomy entries of the given class and context.
     */
    /** Adds the named project topic, so the "Tourismus" project collection is never empty. */
    private function withTopic(array $refs, ?string $name): array
    {
        $topic = $name ? ($this->terms[Topic::class][$name.'|project'] ?? null) : null;
        if ($topic && !in_array($topic->getId(), array_column($refs, 'id'), true)) {
            $refs[] = ['id' => $topic->getId(), 'name' => $topic->getName()];
        }

        return $refs;
    }

    private function refs(string $class, ?string $context = null, int $min = 1, int $max = 2): array
    {
        $candidates = array_values(array_filter(
            $this->terms[$class] ?? [],
            fn ($key) => str_ends_with($key, '|'.$context),
            ARRAY_FILTER_USE_KEY,
        ));
        shuffle($candidates);

        return array_map(
            fn ($entity) => ['id' => $entity->getId(), 'name' => $entity->getName()],
            array_slice($candidates, 0, mt_rand($min, min($max, count($candidates)))),
        );
    }

    private function translations(array $fields): array
    {
        $translations = [];
        foreach (['fr' => 'FR', 'it' => 'IT'] as $locale => $suffix) {
            $translations[$locale] = array_map(
                fn ($value) => is_string($value) && $value !== '' ? $value.' ('.$suffix.')' : $value,
                $fields,
            ) + ['links' => [], 'videos' => []];
        }

        return $translations;
    }

    private function date(string $modifier): string
    {
        return (new \DateTime($modifier))->format(\DateTimeInterface::ATOM);
    }

    private function paragraph(string $subject): string
    {
        return sprintf(
            '<p>%s stärkt die regionale Wertschöpfung und fördert die Zusammenarbeit zwischen Wirtschaft, Gemeinden und Bildungsinstitutionen.</p>'
            .'<p>Das Vorhaben setzt auf <strong>Innovation</strong>, nachhaltige Entwicklung und den Austausch von Wissen in der Region.</p>',
            $subject,
        );
    }

    private function link(string $label): array
    {
        return [['label' => $label, 'value' => 'https://www.example.com']];
    }

    /**
     * @return Contact[]
     */
    private function createContacts(): array
    {
        $base = [
            'isPublic' => true, 'companyName' => '', 'specification' => '', 'gender' => '', 'academicTitle' => '',
            'firstName' => '', 'lastName' => '', 'street' => '', 'zipCode' => '', 'city' => '', 'country' => null,
            'state' => null, 'language' => null, 'phone' => '', 'email' => '', 'linkedIn' => '', 'website' => '',
            'description' => '', 'parent' => null, 'officialEmployment' => null, 'contactGroups' => [], 'employments' => [],
            'translations' => [
                // seeded like the backend forms do: an empty locale would be stored as a JSON array instead of an object
                'fr' => ['city' => '', 'website' => '', 'description' => ''],
                'it' => ['city' => '', 'website' => '', 'description' => ''],
            ],
            'topics' => [], 'userComment' => '',
        ];
        $country = ['id' => $this->terms[Country::class]['Schweiz|']->getId()];

        $companies = [];
        foreach ([
            ['Muster Regionalentwicklung AG', 'Musterstrasse 1', '3800', 'Interlaken', 'Bern'],
            ['Testnetzwerk Innovation GmbH', 'Teststrasse 2', '6003', 'Luzern', 'Luzern'],
            ['Association Exemple Jura', 'Rue de l\'Exemple 3', '2800', 'Delémont', 'Jura'],
        ] as [$name, $street, $zip, $city, $state]) {
            $companies[] = $this->contactService->createContact(array_merge($base, [
                'type' => 'company', 'companyName' => $name, 'street' => $street, 'zipCode' => $zip, 'city' => $city,
                'country' => $country, 'state' => ['id' => $this->terms[State::class][$state.'|']->getId()],
                'email' => 'info@'.strtolower(preg_replace('/[^a-z]/i', '', $name)).'.example',
                'phone' => '+41 31 000 00 00', 'website' => 'https://www.example.com',
                'topics' => $this->refs(Topic::class, 'contact'),
            ]));
        }

        $persons = [];
        foreach ([
            ['male', 'Max', 'Mustermann', 'Dr.'], ['female', 'Jane', 'Doe', ''], ['male', 'John', 'Doe', ''],
            ['female', 'Erika', 'Musterfrau', 'Prof.'], ['other', 'Alex', 'Beispiel', ''],
        ] as $i => [$gender, $firstName, $lastName, $title]) {
            $persons[] = $this->contactService->createContact(array_merge($base, [
                'type' => 'person', 'gender' => $gender, 'firstName' => $firstName, 'lastName' => $lastName,
                'academicTitle' => $title, 'email' => strtolower($firstName.'.'.$lastName).'@example.com',
                'phone' => '+41 79 000 00 0'.$i, 'country' => $country,
                'language' => ['id' => $this->terms[Language::class][($i === 2 ? 'Französisch' : 'Deutsch').'|contact']->getId()],
                'topics' => $this->refs(Topic::class, 'contact'),
            ]));
        }

        $employments = [];
        foreach ($persons as $i => $person) {
            $employments[] = $this->employmentService->createEmployment([
                'company' => ['id' => $companies[$i % count($companies)]->getId()],
                'employee' => ['id' => $person->getId()],
                'contactGroups' => [], 'translations' => ['fr' => ['role' => null], 'it' => ['role' => null]],
                'position' => ['Geschäftsführerin', 'Projektleiter', 'Chargée de projet', 'Präsident', 'Fachspezialist:in'][$i],
                'role' => $i === 0 ? 'Leitung' : 'Mitarbeit',
            ]);
        }

        $groupBase = [
            'isPublic' => true, 'parent' => null, 'contacts' => [], 'employments' => [], 'publicOptIn' => false,
            'translations' => ['fr' => ['name' => ''], 'it' => ['name' => '']],
        ];
        // the contacts embed lists members of subgroups, grouped by their parent group ("Akteursebene")
        $memberships = [
            ['Bund', 'Fachstellen des Bundes', [0], [0]],
            ['Kantone', 'Kantonale NRP-Fachstellen', [1], [1, 3]],
            ['Regionen', 'Regionalmanagements', [2], [2, 4]],
        ];
        foreach ($memberships as $position => [$parentName, $groupName, $companyIndexes, $personIndexes]) {
            $parent = $this->contactGroupService->createContactGroup(array_merge($groupBase, [
                'position' => $position + 1, 'name' => $parentName,
            ]));
            $this->contactGroupService->createContactGroup(array_merge($groupBase, [
                'position' => 1, 'name' => $groupName, 'parent' => ['id' => $parent->getId()],
                'contacts' => array_merge(
                    array_map(fn ($i) => ['id' => $companies[$i]->getId()], $companyIndexes),
                    array_map(fn ($i) => ['id' => $persons[$i]->getId()], $personIndexes),
                ),
                'employments' => array_map(
                    fn ($i) => ['id' => $employments[$i]->getId(), 'employee' => ['id' => $persons[$i]->getId()]],
                    $personIndexes,
                ),
            ]));
        }

        $this->contactGroupService->createContactGroup(array_merge($groupBase, [
            'position' => 10, 'name' => 'Newsletter regioS', 'isPublic' => false, 'publicOptIn' => true,
            'contacts' => array_map(fn ($c) => ['id' => $c->getId()], $persons),
        ]));

        return array_merge($companies, $persons);
    }

    private function createProjects(array $contacts): int
    {
        $titles = [
            'Bergbahnen Zukunft 2030', 'Digitales Dorfzentrum Entlebuch', 'Holzcluster Graubünden', 'Wassertourismus am Lago Maggiore',
            'Coworking Spaces im Jura', 'Regionale Produkte Oberwallis', 'Energieregion Goms', 'Innovationspark Zentralschweiz',
            'Kulturweg Emmental', 'Mobilität im ländlichen Raum', 'Fachkräfte für die Region', 'Smart Village Val-de-Travers',
        ];

        foreach ($titles as $i => $title) {
            $start = mt_rand(-36, 6);
            $this->projectService->createProject([
                'title' => $title,
                'isPublic' => $i !== 11,
                'projectCode' => sprintf('TEST-%04d', $i + 1),
                'keywords' => 'Regionalentwicklung, Test',
                'description' => $this->paragraph($title),
                'topics' => $this->withTopic($this->refs(Topic::class, 'project'), $i % 3 === 0 ? 'Tourismus' : null),
                'tags' => $this->refs(Tag::class, 'project', 0, 2),
                'geographicRegions' => $this->refs(GeographicRegion::class, 'project', 1, 1),
                'countries' => [['id' => $this->terms[Country::class]['Schweiz|']->getId()]],
                'states' => $this->refs(State::class, null, 1, 2),
                'programs' => $this->refs(Program::class, null, 1, 1),
                'instruments' => $this->refs(Instrument::class, 'project', 1, 1),
                // the project collection embed only lists projects that have every taxonomy, business sectors included
                'businessSectors' => $this->refs(BusinessSector::class, null, 1, 2),
                'projectCosts' => mt_rand(5, 400) * 5000,
                'financing' => [['id' => 'costsFederation', 'value' => mt_rand(1, 20) * 10000], ['id' => 'costsCanton', 'value' => mt_rand(1, 20) * 10000]],
                'startDate' => $this->date("first day of $start months"),
                'endDate' => $this->date('first day of '.($start + mt_rand(12, 36)).' months'),
                'dates' => [],
                'contacts' => [[
                    'name' => $contacts[3 + $i % 5]->getFirstName().' '.$contacts[3 + $i % 5]->getLastName(),
                    'title' => 'Projektleitung', 'salutation' => '',
                ]],
                'links' => $this->link('Projektwebsite'),
                'videos' => [], 'images' => [], 'files' => [],
                'lat' => null, 'lng' => null,
                'translations' => $this->translations(['title' => $title, 'description' => $this->paragraph($title)]) ,
            ]);
        }

        return count($titles);
    }

    private function createEvents(): int
    {
        $events = [
            ['regiosuisse-Konferenz 2027', 'konferenz', '+30 days'], ['Café-R: Wohnen im Berggebiet', 'cafe-r', '+10 days'],
            ['Einstiegskurs Regionalentwicklung', 'einstiegskurs', '+45 days'], ['Wissenschaftsforum Regionalentwicklung', 'wissenschaftsforum', '+90 days'],
            ['Formation-Echange: Tourisme durable', 'fsk', '+60 days'], ['Webinar Digitalisierung in Regionen', 'regiosuisse', '+5 days'],
            ['Netzwerktreffen Energieregionen', 'external', '-20 days'], ['Café-R: Fachkräftemangel', 'cafe-r', '-60 days'],
        ];

        foreach ($events as $i => [$title, $type, $when]) {
            $start = new \DateTime($when.' 09:00');
            $this->eventService->createEvent([
                'isPublic' => true, 'isPromotedDE' => $i === 0, 'isPromotedFR' => $i === 4, 'isPromotedIT' => false,
                'title' => $title, 'description' => $this->paragraph($title), 'text' => $this->paragraph($title),
                'organizer' => 'Testveranstalter GmbH', 'location' => ['Bern', 'Luzern', 'Online', 'Lausanne'][$i % 4],
                'contact' => 'kontakt@example.com', 'contactInfo' => '', 'type' => $type, 'color' => '#9C0F06',
                'startDate' => $start->format(\DateTimeInterface::ATOM),
                'endDate' => (clone $start)->modify('+7 hours')->format(\DateTimeInterface::ATOM),
                'topics' => $this->refs(Topic::class, 'event'), 'languages' => $this->refs(Language::class, 'event', 1, 2),
                'locations' => $this->refs(Location::class, 'event', 1, 1), 'programs' => $this->eventSchedule(),
                'registration' => 'https://www.example.com/anmeldung',
                'links' => $this->link('Programm'), 'videos' => [], 'images' => [], 'files' => [],
                'translations' => $this->translations(['title' => $title, 'description' => $this->paragraph($title)]),
            ]);
        }

        return count($events);
    }

    /**
     * Event programme (schedule): blocks of time slots, each with descriptions, as the event form creates them.
     */
    private function eventSchedule(): array
    {
        $translated = fn (array $fields) => ['fr' => $fields, 'it' => $fields];
        $unit = fn (string $time, string $text) => [
            'time' => $time,
            'descriptions' => [['value' => $text, 'translations' => $translated(['value' => $text])]],
            'translations' => $translated(['time' => $time]),
        ];

        return [
            ['title' => 'Vormittag', 'translations' => $translated(['title' => 'Matin']), 'units' => [
                $unit('09:00', 'Begrüssung und Einführung'),
                $unit('09:30', 'Referat: Regionalentwicklung im Wandel'),
                $unit('11:00', 'Workshops in Gruppen'),
            ]],
            ['title' => 'Nachmittag', 'translations' => $translated(['title' => 'Après-midi']), 'units' => [
                $unit('13:30', 'Podiumsdiskussion'),
                $unit('15:30', 'Apéro und Networking'),
            ]],
        ];
    }

    private function createEducations(): int
    {
        $names = ['CAS Regionalentwicklung', 'Kurs Projektmanagement in Regionen', 'Lehrgang Tourismusmanagement', 'Weiterbildung Standortförderung'];

        foreach ($names as $name) {
            $this->educationService->createEducation([
                'isPublic' => true, 'name' => $name, 'description' => $this->paragraph($name), 'text' => $this->paragraph($name),
                'organizer' => 'Testuniversität Luzern', 'location' => 'Luzern', 'contact' => 'weiterbildung@example.com',
                'educationTypes' => $this->refs(EducationType::class, 'education', 1, 1),
                'languages' => $this->refs(Language::class, 'education', 1, 1),
                'locations' => $this->refs(Location::class, 'education', 1, 1),
                'links' => $this->link('Anmeldung'), 'videos' => [], 'images' => [], 'files' => [],
                'translations' => $this->translations(['name' => $name]),
            ]);
        }

        return count($names);
    }

    private function createJobs(): int
    {
        $jobs = [
            ['Projektleiter:in Regionalentwicklung', 'Muster Regionalentwicklung AG'], ['Praktikum Kommunikation', 'Testorganisation'],
            ['Geschäftsführer:in Tourismusorganisation', 'Testtourismus Graubünden'], ['Chargé·e de projet innovation', 'Association Exemple Jura'],
        ];

        foreach ($jobs as $i => [$name, $employer]) {
            $this->jobService->createJob([
                'isPublic' => true, 'position' => $i + 1, 'name' => $name, 'title' => $name,
                'description' => $this->paragraph($name), 'employer' => $employer, 'location' => ['Interlaken', 'Bern', 'Chur', 'Delémont'][$i],
                'contact' => 'jobs@example.com', 'contactInfo' => '',
                'applicationDeadline' => $this->date('+'.(14 + $i * 10).' days'),
                'locations' => $this->refs(Location::class, 'job', 1, 1), 'stints' => $this->refs(Stint::class, 'job', 1, 1),
                'links' => $this->link('Stelleninserat'), 'files' => [],
                'translations' => $this->translations(['name' => $name]),
            ]);
        }

        return count($jobs);
    }

    private function createPosts(): int
    {
        $titles = [
            'Neue Ausschreibung für Modellvorhaben', 'Rückblick auf die regiosuisse-Konferenz', 'Wissensgemeinschaft Tourismus gestartet',
            'Monitoring NRP: Ergebnisse 2026', 'Interview: Regionen im Wandel',
        ];

        foreach ($titles as $i => $title) {
            $this->postService->createPost([
                'isPublic' => true, 'title' => $title, 'description' => $this->paragraph($title), 'text' => $this->paragraph($title),
                'date' => $this->date('-'.($i * 12).' days'), 'topics' => $this->refs(Topic::class, 'post'),
                'links' => $this->link('Mehr erfahren'), 'videos' => [], 'images' => [], 'files' => [],
                'translations' => $this->translations(['title' => $title, 'description' => $this->paragraph($title)]),
            ]);
        }

        return count($titles);
    }

    private function createPublications(): int
    {
        $titles = ['Leitfaden Regionale Innovationssysteme', 'Studie Fachkräfte im Berggebiet', 'Praxisblatt Coworking', 'Jahresbericht Regionalpolitik'];

        foreach ($titles as $i => $title) {
            $this->publicationService->createPublication([
                'isPublic' => true, 'title' => $title, 'description' => $this->paragraph($title), 'keywords' => 'Publikation, Test',
                'type' => $i % 2 ? 'project' : 'publication', 'url' => 'https://www.example.com/publikationen',
                'licenseType' => 'CC BY', 'licenseName' => 'Creative Commons Namensnennung (CC BY)',
                'licenseUrl' => 'https://creativecommons.org/licenses/by/4.0/', 'licenseAttribution' => 'Testverlag AG',
                'rightsHolder' => 'Testverlag AG', 'authors' => [['name' => 'Max Mustermann']], 'organizations' => [['name' => 'Testorganisation']],
                'topics' => $this->refs(Topic::class, 'publication'),
                'geographicRegions' => $this->refs(GeographicRegion::class, 'publication', 1, 1),
                'languages' => $this->refs(Language::class, 'publication', 1, 1),
                'startDate' => $this->date('-'.($i + 1).' months'), 'endDate' => null,
                'email' => 'kontakt@example.com', 'contactInfo' => '', 'files' => [],
                'translations' => $this->translations(['title' => $title]),
            ]);
        }

        return count($titles);
    }

    private function createRegions(array $contacts): int
    {
        $regions = [
            ['Testregion Oberland', 'nrp', '#B4BE00', ['Bern']], ['Testregion Luzern', 'nrp', '#4A90D9', ['Luzern']],
            ['Test-RIS Westschweiz', 'ris', '#9C0F06', ['Lausanne', 'Delémont']], ['Test-Energieregion Goms', 'energy', '#F39983', ['Brig-Glis']],
        ];

        foreach ($regions as $i => [$name, $type, $color, $cities]) {
            $this->regionService->createRegion([
                'isPublic' => true, 'name' => $name, 'type' => $type, 'url' => 'https://www.example.com', 'color' => $color,
                'description' => $this->paragraph($name),
                'cities' => array_map(fn ($city) => ['id' => $this->terms[City::class][$city.'|region']->getId()], $cities),
                'contacts' => [['id' => $contacts[$i % 3]->getId()]],
                'tags' => $this->refs(Tag::class, 'region', 0, 2),
                'translations' => $this->translations(['name' => $name]),
            ]);
        }

        return count($regions);
    }

    private function createFinancialSupports(): int
    {
        $names = ['Testdarlehen Infrastruktur', 'Muster-Tourismusförderung', 'Testförderung Kanton Bern', 'Musterstiftung für Berggebiete'];

        foreach ($names as $i => $name) {
            $this->financialSupportService->createFinancialSupport([
                'position' => $i + 1, 'isPublic' => true, 'name' => $name, 'description' => $this->paragraph($name),
                'additionalInformation' => '<p>Gesuche können laufend eingereicht werden.</p>',
                'policies' => '<p>Gemäss Bundesgesetz über Regionalpolitik.</p>',
                'application' => '<p>Gesuch beim kantonalen Fachstelle einreichen.</p>',
                'inclusionCriteria' => '<p>Projekte mit regionaler Wirkung.</p>', 'exclusionCriteria' => '<p>Reine Betriebskosten.</p>',
                'financingRatio' => 'bis 50%', 'res' => $i === 0 ? 'Projekte im Rahmen der Regionalen Innovationssysteme (RIS) werden prioritär behandelt.' : '',
                'startDate' => null, 'endDate' => null,
                'authorities' => $this->refs(Authority::class, 'financial-support', 1, 1),
                'states' => $this->refs(State::class, null, 1, 3),
                'beneficiaries' => $this->refs(Beneficiary::class, 'financial-support', 1, 2),
                'topics' => $this->refs(Topic::class, 'financial-support'),
                'projectTypes' => $this->refs(ProjectType::class, 'financial-support', 1, 2),
                'instruments' => $this->refs(Instrument::class, 'financial-support', 1, 1),
                'geographicRegions' => $this->refs(GeographicRegion::class, 'financial-support', 1, 2),
                'links' => $this->link('Weitere Informationen'), 'contacts' => [], 'logo' => null,
                'translations' => $this->translations(['name' => $name]),
            ]);
        }

        return count($names);
    }

    private function createCircularEconomyProjects(): int
    {
        $titles = ['Reparaturcafé Netzwerk', 'Kreislauf-Bau im Berggebiet', 'Upcycling Textilien Ostschweiz'];

        foreach ($titles as $i => $title) {
            $this->circularEconomyProjectService->createCircularEconomyProject([
                'title' => $title, 'type' => $i === 0 ? 'exemplary' : 'project', 'isPublic' => true, 'keywords' => 'Kreislaufwirtschaft',
                'description' => $this->paragraph($title), 'topics' => $this->refs(Topic::class, 'circularEconomyProject'),
                'tags' => $i === 0 ? array_merge(...array_map(
                    fn ($group) => $this->refs(Tag::class, 'circularEconomyProject:'.$group, 1, 2),
                    ['hierarchy', 'topic', 'action', 'policy', 'actor'],
                )) : [],
                'geographicRegions' => $this->refs(GeographicRegion::class, 'circularEconomyProject', 1, 1),
                'countries' => [['id' => $this->terms[Country::class]['Schweiz|']->getId()]],
                'states' => $this->refs(State::class, null, 1, 1), 'instruments' => $this->refs(Instrument::class, 'circularEconomyProject', 1, 1),
                'businessSectors' => $this->refs(BusinessSector::class, null, 1, 1),
                'startDate' => $this->date('-1 year'), 'endDate' => $this->date('+1 year'),
                'links' => $this->link('Projektwebsite'), 'videos' => [], 'images' => [], 'files' => [],
                'translations' => $this->translations(['title' => $title]),
            ]);
        }

        return count($titles);
    }

    private function createCollections(): int
    {
        $this->projectCollectionService->createProjectCollection([
            'title' => 'Tourismusprojekte', 'isDynamic' => true, 'description' => 'Alle Projekte zum Thema Tourismus',
            'selection' => [], 'filters' => [['type' => 'topic', 'value' => 'Tourismus']],
        ]);
        $this->eventCollectionService->createEventCollection([
            'title' => 'Café-R Reihe', 'isDynamic' => true, 'description' => 'Alle Café-R Veranstaltungen',
            'selection' => [], 'filters' => [],
        ]);

        return 2;
    }
}
