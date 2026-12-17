<?php

namespace App\Controller;

use App\Entity\City;
use App\Entity\Contact;
use App\Service\RegionService;
use App\Util\PvTrans;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr\Join;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use App\Entity\Region;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

#[Route(path: '/api/v1/regions', name: 'api_regions_')]
class ApiRegionsController extends AbstractController
{
    use QueryParameterTrait;

    
    #[Route(path: '', name: 'index', methods: ['GET'])]
    #[OA\Parameter(
        name: 'term',
        description: 'Search term',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string'),
    )]
    #[OA\Parameter(
        name: 'type[]',
        description: 'Include only specific region types (both name or id are valid values)',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'array', items: new OA\Items(type: 'string')),
    )]
    #[OA\Parameter(
        name: 'limit',
        description: 'Limit returned items',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'integer'),
    )]
    #[OA\Parameter(
        name: 'offset',
        description: 'Skip returned items',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'integer'),
    )]
    #[OA\Parameter(
        name: 'orderBy[]',
        description: 'Order items by field',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string', enum: ['id', 'createdAt', 'updatedAt']),
    )]
    #[OA\Parameter(
        name: 'orderDirection[]',
        description: 'Set order direction',
        in: 'query',
        required: false,
        schema: new OA\Schema(type: 'string', enum: ['ASC', 'DESC']),
    )]
    #[OA\Response(
        response: 200,
        description: 'Returns all regions',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(ref: new Model(type: Region::class, groups: ['id', 'region']))
        )
    )]
    #[OA\Tag(name: 'Regions')]
    public function index(Request $request, EntityManagerInterface $em,
                          NormalizerInterface $normalizer): JsonResponse
    {
        $qb = $em->createQueryBuilder();

        $qb
            ->select('r')
            ->from(Region::class, 'r')
        ;

        if($this->queryParam($request, 'term')) {
            $qb
                ->andWhere('(r.name LIKE :term OR r.translations LIKE :term)')
                ->setParameter('term', '%'.$this->queryParam($request, 'term').'%');
        }

        if($this->queryParam($request, 'type') && is_array($this->queryParam($request, 'type')) && count($this->queryParam($request, 'type'))) {

            $typeQuery = [];

            foreach($this->queryParam($request, 'type') as $key => $type) {

                $typeQuery[] = 'r.type = :type'.$key;

                $qb
                    ->setParameter('type'.$key, $type)
                ;
            }

            $qb
                ->andWhere(implode(' OR ', $typeQuery))
            ;

        }

        if($this->queryParam($request, 'limit')) {
            $qb->setMaxResults($this->queryParam($request, 'limit'));
        }

        if($this->queryParam($request, 'offset')) {
            $qb->setFirstResult($this->queryParam($request, 'offset'));
        }

        if($this->queryParam($request, 'orderBy') && is_array($this->queryParam($request, 'orderBy')) && count($this->queryParam($request, 'orderBy'))) {

            foreach($this->queryParam($request, 'orderBy') as $key => $orderBy) {

                if(!in_array($orderBy, ['id', 'createdAt', 'updatedAt'])) {
                    continue;
                }

                $direction = 'ASC';

                if($this->queryParam($request, 'orderDirection') && is_array($this->queryParam($request, 'orderDirection')) &&
                    count($this->queryParam($request, 'orderDirection')) && array_key_exists($key, $this->queryParam($request, 'orderDirection')) &&
                    in_array($this->queryParam($request, 'orderDirection')[$key], ['ASC', 'DESC'])) {
                    $direction = $this->queryParam($request, 'orderDirection')[$key];
                }

                $qb
                    ->addOrderBy('r.'.$orderBy, $direction)
                ;

            }

        } else {
            $qb
                ->addOrderBy('r.name', \SortDirection::Ascending)
            ;
        }

        $regions = $qb->getQuery()->getResult();

        $result = $normalizer->normalize($regions, null, [
            'groups' => ['id', 'region'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'get', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns a single region',
        content: new OA\JsonContent(
            ref: new Model(type: Region::class, groups: ['id', 'region'])
        )
    )]
    #[OA\Tag(name: 'Regions')]
    public function find(Request $request, EntityManagerInterface $em,
                         NormalizerInterface $normalizer): JsonResponse
    {
        $region = $em->getRepository(Region::class)
            ->find($request->attributes->get('id'));

        $result = $normalizer->normalize($region, null, [
            'groups' => ['id', 'region', 'region_type', 'language', 'location'],
        ]);

        return $this->json($result);
    }
    
    #[Route(path: '', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Create an region',
        content: new OA\JsonContent(
            ref: new Model(type: Region::class, groups: ['id', 'region'])
        )
    )]
    #[OA\Tag(name: 'Regions')]
    #[Security(name: 'cookieAuth')]
    public function create(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, RegionService $regionService, CacheInterface $cache): JsonResponse
    {

        $payload = json_decode($request->getContent(), true);

        if(($errors = $regionService->validateRegionPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $region = $regionService->createRegion($payload);

        $result = $normalizer->normalize($region, null, [
            'groups' => ['id', 'region'],
        ]);

        foreach(['de', 'fr', 'it', 'en'] as $locale) {
            $cache->delete('geojson');
            $cache->delete('cities.geojson'.'.'.$locale);
            $cache->delete('regions.geojson.'.md5($region->getType()).'.'.$locale);
            $cache->delete('regions.geojson.'.$region->getId().'.'.$locale);
        }

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'update', methods: ['PUT'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Update an region',
        content: new OA\JsonContent(
            ref: new Model(type: Region::class, groups: ['id', 'region'])
        )
    )]
    #[OA\Tag(name: 'Regions')]
    #[Security(name: 'cookieAuth')]
    public function update(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, RegionService $regionService, CacheInterface $cache): JsonResponse
    {

        $region = $em->getRepository(Region::class)
            ->find($request->attributes->get('id'));

        $payload = json_decode($request->getContent(), true);

        if(($errors = $regionService->validateRegionPayload($payload)) !== true) {
            return $this->json($errors, 400);
        }

        $region = $regionService->updateRegion($region, $payload);

        $result = $normalizer->normalize($region, null, [
            'groups' => ['id', 'region'],
        ]);

        foreach(['de', 'fr', 'it', 'en'] as $locale) {
            $cache->delete('geojson');
            $cache->delete('cities.geojson'.'.'.$locale);
            $cache->delete('regions.geojson.'.md5($region->getType()).'.'.$locale);
            $cache->delete('regions.geojson.'.$region->getId().'.'.$locale);
        }

        return $this->json($result);
    }
    
    #[Route(path: '/{id}', name: 'delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Delete an region',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Regions')]
    #[Security(name: 'cookieAuth')]
    public function delete(Request $request, EntityManagerInterface $em,
                           NormalizerInterface $normalizer, RegionService $regionService, CacheInterface $cache): JsonResponse
    {

        $region = $em->getRepository(Region::class)
            ->find($request->attributes->get('id'));

        $regionService->deleteRegion($region);

        foreach(['de', 'fr', 'it', 'en'] as $locale) {
            $cache->delete('geojson');
            $cache->delete('cities.geojson'.'.'.$locale);
            $cache->delete('regions.geojson.'.md5($region->getType()).'.'.$locale);
            $cache->delete('regions.geojson.'.$region->getId().'.'.$locale);
        }

        return $this->json([]);
    }

    private function roundGeojsonCoordinates(array $geometry, int $precision): array
    {

        $round = function ($value) use (&$round, $precision) {

            if (!is_array($value)) {
                return $value;
            }

            if (
                count($value) === 2 &&
                is_numeric($value[0]) &&
                is_numeric($value[1])
            ) {
                return [
                    round($value[0], $precision),
                    round($value[1], $precision),
                ];
            }

            foreach ($value as $k => $v) {
                $value[$k] = $round($v);
            }

            return $value;

        };

        $geometry['coordinates'] = $round($geometry['coordinates']);

        return $geometry;

    }

    #[Route(path: '/{type}/geojson/{_locale}.json', name: 'regions_geojson', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns geojson',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Regions')]
    public function regionsGeojson(Request $request, EntityManagerInterface $em,
                         NormalizerInterface $normalizer, CacheInterface $cache, string $nodeJs): JsonResponse
    {
        $geojson = $cache->get('regions.geojson.'.md5($request->attributes->get('type')).'.'.$request->getLocale(), function (ItemInterface $item) use ($cache, $em, $request, $normalizer, $nodeJs) {

            $item->expiresAt(new \DateTime('+720 days'));

            $geojson = [
                'type' => 'FeatureCollection',
                'features' => [],
            ];

            $geojsonCities = file_get_contents(__DIR__.'/../../config/gis/cities.json');
            $geojsonCities = json_decode($geojsonCities, true);

            $regions = $em->getRepository(Region::class)
                ->findBy([
                    'type' => $request->attributes->get('type'),
                    'isPublic' => true,
                ]);

            foreach($regions as $region) {

                $feature = $cache->get('regions.geojson.'.$region->getId().'.'.$request->getLocale(), function (ItemInterface $item) use ($region, $geojsonCities, $em, $request, $normalizer, $nodeJs) {

                    $item->expiresAt(new \DateTime('+720 days'));

                    $tags = [];

                    foreach($region->getTags() as $tag) {
                        if(!$tag->getIsPublic()) {
                            continue;
                        }

                        $tags[] = $tag;
                    }

                    $feature = [
                        'id' => $region->getId(),
                        'type' => 'Feature',
                        'properties' => [
                            'id' => $region->getId(),
                            'name' => PvTrans::trans($region, 'name', $request->getLocale()),
                            'color' => $region->getColor(),
                            'tags' => $normalizer->normalize($tags, null, [
                                'groups' => ['id', 'tag'],
                            ]),
                            'cities' => [],
                        ],
                        'geometry' => [
                            'type' => 'Polygon',
                            'coordinates' => [],
                        ],
                    ];

                    foreach($geojsonCities['features'] as $geojsonCity) {

                        foreach($region->getCities() as $city) {

                            if($city->getMunicipalNumber() !== $geojsonCity['properties']['GMDNR']) {
                                continue;
                            }

                            $feature['properties']['cities'][] = $normalizer->normalize($city, null, [
                                'groups' => ['id', 'city'],
                            ]);

                            if(!count($feature['geometry']['coordinates'])) {
                                $feature['geometry'] = $geojsonCity['geometry'];

                                continue;
                            }

                            $geom1Json = json_encode($feature['geometry'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            $geom2Json = json_encode($geojsonCity['geometry'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                            if ($geom1Json === false || $geom2Json === false) {
                                throw new \RuntimeException('Failed to encode geometry JSON: ' . json_last_error_msg());
                            }

                            $tmp1 = tempnam(sys_get_temp_dir(), 'gis-geom1-');
                            $tmp2 = tempnam(sys_get_temp_dir(), 'gis-geom2-');
                            $tmp3 = tempnam(sys_get_temp_dir(), 'gis-geom3-');

                            if ($tmp1 === false || $tmp2 === false) {
                                throw new \RuntimeException('Failed to create temp files.');
                            }

                            try {

                                if (file_put_contents($tmp1, $geom1Json) === false) {
                                    throw new \RuntimeException('Failed to write temp geometry 1 file.');
                                }

                                if (file_put_contents($tmp2, $geom2Json) === false) {
                                    throw new \RuntimeException('Failed to write temp geometry 2 file.');
                                }

                                $cmd = sprintf(
                                    '%s %s union %s %s > %s',
                                    escapeshellcmd($nodeJs),
                                    escapeshellarg(__DIR__ . '/../../bin/gis-util'),
                                    escapeshellarg('@' . $tmp1),
                                    escapeshellarg('@' . $tmp2),
                                    escapeshellarg($tmp3)
                                );

                                shell_exec($cmd);

                                $out = file_get_contents($tmp3);
                                if (!$out) {
                                    throw new \RuntimeException('gis-util execution failed (output file has no content).');
                                }

                                $decoded = json_decode($out, true);
                                if (!is_array($decoded)) {
                                    throw new \RuntimeException('Invalid JSON output from gis-util: '.$out);
                                }
                                if (!array_key_exists('geometry', $decoded)) {
                                    throw new \RuntimeException('gis-util output missing geometry field.');
                                }

                                $feature['geometry'] = $decoded['geometry'];
                                $feature['geometry'] = $this->roundGeojsonCoordinates($feature['geometry'], 5);

                            } finally {
                                if (is_string($tmp1) && file_exists($tmp1)) {
                                    @unlink($tmp1);
                                }
                                if (is_string($tmp2) && file_exists($tmp2)) {
                                    @unlink($tmp2);
                                }
                                if (is_string($tmp3) && file_exists($tmp3)) {
                                    @unlink($tmp3);
                                }
                            }

                        }

                    }

                    return $feature;

                });

                $geojson['features'][] = $feature;

            }

            $geojson['intersections'] = $this->computeRegionIntersections($geojson['features'], $nodeJs);

            return json_encode($geojson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        });

        return new JsonResponse($geojson, 200, [], true);
    }
    
    private function computeRegionIntersections(array $features, string $nodeJs): array
    {
        $empty = [
            'type' => 'FeatureCollection',
            'features' => [],
        ];

        if (count($features) < 2) {
            return $empty;
        }

        // Only geometry matters for intersection; strip properties to keep the payload small.
        $collection = [
            'type' => 'FeatureCollection',
            'features' => array_map(static function ($feature) {
                return [
                    'type' => 'Feature',
                    'properties' => new \stdClass(),
                    'geometry' => $feature['geometry'],
                ];
            }, array_values($features)),
        ];

        $inJson = json_encode($collection, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($inJson === false) {
            throw new \RuntimeException('Failed to encode intersection input JSON: ' . json_last_error_msg());
        }

        $tmpIn = tempnam(sys_get_temp_dir(), 'gis-int-in-');
        $tmpOut = tempnam(sys_get_temp_dir(), 'gis-int-out-');

        if ($tmpIn === false || $tmpOut === false) {
            throw new \RuntimeException('Failed to create temp files.');
        }

        try {

            if (file_put_contents($tmpIn, $inJson) === false) {
                throw new \RuntimeException('Failed to write intersection input file.');
            }

            $cmd = sprintf(
                '%s %s intersect %s > %s',
                escapeshellcmd($nodeJs),
                escapeshellarg(__DIR__ . '/../../bin/gis-util'),
                escapeshellarg('@' . $tmpIn),
                escapeshellarg($tmpOut)
            );

            shell_exec($cmd);

            $out = file_get_contents($tmpOut);

            if (!$out) {
                throw new \RuntimeException('gis-util intersect execution failed (output file has no content).');
            }

            $decoded = json_decode($out, true);

            if (!is_array($decoded) || !isset($decoded['type'])) {
                throw new \RuntimeException('Invalid JSON output from gis-util intersect: ' . $out);
            }

            if (isset($decoded['features']) && is_array($decoded['features'])) {
                foreach ($decoded['features'] as $key => $intersectFeature) {
                    if (isset($intersectFeature['geometry'])) {
                        $decoded['features'][$key]['geometry'] = $this->roundGeojsonCoordinates(
                            $intersectFeature['geometry'],
                            5
                        );
                    }
                }
            }

            return $decoded;

        } finally {
            if (is_string($tmpIn) && file_exists($tmpIn)) {
                @unlink($tmpIn);
            }
            if (is_string($tmpOut) && file_exists($tmpOut)) {
                @unlink($tmpOut);
            }
        }
    }

    #[Route(path: '/geojson/cities/{_locale}.json', name: 'cities_geojson', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'Returns geojson',
        content: new OA\JsonContent(
            type: 'array',
            items: new OA\Items(type: 'string'),
            default: []
        )
    )]
    #[OA\Tag(name: 'Regions')]
    public function geojson(Request $request, EntityManagerInterface $em,
                         NormalizerInterface $normalizer, CacheInterface $cache): JsonResponse
    {
        $geojson = $cache->get('cities.geojson'.'.'.$request->getLocale(), function (ItemInterface $item) use ($em, $request, $normalizer) {
            $item->expiresAt(new \DateTime('+720 days'));

            $geojson = file_get_contents(__DIR__.'/../../config/gis/cities.json');
            $geojson = json_decode($geojson, true);

            foreach($geojson['features'] as $featureKey => $feature) {

                $geojson['features'][$featureKey]['geometry'] = $this->roundGeojsonCoordinates(
                    $feature['geometry'],
                    5
                );

                $municipalNumber = $feature['properties']['GMDNR'];
                $city = $em->getRepository(City::class)->findOneBy([
                    'municipalNumber' => $municipalNumber,
                ]);

                $geojson['features'][$featureKey]['properties']['regions'] = [];

                if(!$city) {
                    continue;
                }

                $geojson['features'][$featureKey]['properties']['city'] = [
                    'id' => $city->getId(),
                    'name' => PvTrans::trans($city, 'name', $request->getLocale()),
                ];

                $qb = $em->createQueryBuilder();
                $qb
                    ->select('r')
                    ->from(Region::class, 'r')
                    ->leftJoin('r.cities', 'c')
                    ->andWhere('c.id = :cityId')
                    ->setParameter('cityId', $city->getId())
                    ->andWhere('r.isPublic = :isPublic')
                    ->setParameter('isPublic', true)
                ;

                $regions = $qb->getQuery()->getResult();

                foreach($regions as $region) {
                    $geojson['features'][$featureKey]['properties']['regions'][] = [
                        'id' => $region->getId(),
                        'name' => PvTrans::trans($region, 'name', $request->getLocale()),
                        'type' => $region->getType(),
                        'color' => $region->getColor(),
                    ];
                }

            }

            return json_encode($geojson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        });

        return new JsonResponse($geojson, 200, [], true);
    }

    #[Route(path: '.xlsx', name: 'xlsx', methods: ['GET'])]
    #[IsGranted('ROLE_EDITOR')]
    #[OA\Response(
        response: 200,
        description: 'Returns a file',
        content: new OA\MediaType(mediaType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', schema: new OA\Schema(type: 'string', format: 'binary'))
    )]
    #[OA\Tag(name: 'Regions')]
    #[Security(name: 'cookieAuth')]
    public function xlsx(Request $request, EntityManagerInterface $em): Response
    {
        $regions = $em->getRepository(Region::class)
            ->findBy([], [
                'id' => 'ASC',
            ]);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        foreach(['de', 'fr', 'it'] as $localeIndex => $locale) {

            $sheet = new Worksheet(null, 'Regionen - '.strtoupper($locale));
            $spreadsheet->addSheet($sheet, $localeIndex);

            $sheet = $spreadsheet->getSheet($localeIndex);

            $columns = [
                'ID' => 'A',
                'Status' => 'B',
                'Typ' => 'C',
                'Bezeichnung' => 'D',
                'URL' => 'E',
                'Farbe' => 'F',
                'Beschreibung' => 'G',
                'Beschreibung (Formatiert)' => 'H',
                'Gemeinden' => 'I',
                'Kontakte' => 'J',
            ];

            $row = 1;

            foreach($columns as $columnLabel => $column) {
                $sheet->getColumnDimension($column)->setWidth(20);
                $sheet->setCellValue($column.$row, $columnLabel);
            }

            $sheet->getColumnDimension($columns['Typ'])->setWidth(30);
            $sheet->getColumnDimension($columns['Bezeichnung'])->setWidth(40);
            $sheet->getColumnDimension($columns['URL'])->setWidth(60);
            $sheet->getColumnDimension($columns['Beschreibung'])->setWidth(100);
            $sheet->getColumnDimension($columns['Beschreibung (Formatiert)'])->setWidth(100);
            $sheet->getColumnDimension($columns['Gemeinden'])->setWidth(200);
            $sheet->getColumnDimension($columns['Kontakte'])->setWidth(100);

            $row++;

            $regionTypes = [
                'nrp' => 'NRP-Regionen',
                'intercantonal' => 'Überkantonale Programme',
                'ris' => 'Regionale Innovationssysteme (RIS)',
                'cantonal' => 'Kantonale NRP-Fachstellen',
                'energy' => 'Energieregionen',
            ];

            /** @var Region $region */
            foreach($regions as $region) {
                $sheet->setCellValue($columns['ID'].$row, $region->getId());
                $sheet->setCellValue($columns['Status'].$row, $region->getIsPublic() ? 'Öffentlich' : 'Entwurf');
                $sheet->setCellValue($columns['Typ'].$row, $region->getType() && isset($regionTypes[$region->getType()]) ? $regionTypes[$region->getType()] : '');
                $sheet->setCellValue($columns['Bezeichnung'].$row, PvTrans::trans($region, 'name', $locale));
                $sheet->setCellValue($columns['URL'].$row, PvTrans::trans($region, 'url', $locale));
                $sheet->setCellValue($columns['Farbe'].$row, PvTrans::trans($region, 'color', $locale));
                $sheet->setCellValue($columns['Beschreibung'].$row, html_entity_decode(strip_tags(PvTrans::trans($region, 'description', $locale) ?: '')));
                $sheet->setCellValue($columns['Beschreibung (Formatiert)'].$row, PvTrans::trans($region, 'description', $locale));

                $entities = [];
                foreach($region->getCities() as $entity) {
                    $entities[] = PvTrans::trans($entity, 'name', $locale);
                }
                $sheet->setCellValue($columns['Gemeinden'].$row, implode(', ', $entities));

                $entities = [];
                /** @var Contact $entity */
                foreach($region->getContacts() as $entity) {
                    $address = '';
                    $company = null;

                    if(count($entity->getEmployments())) {
                        $company = $entity->getEmployments()[0]->getCompany();
                    }

                    if($company) {
                        $address .= $company->getCompanyName().PHP_EOL;
                    } else if($entity->getCompanyName()) {
                        $address .= $entity->getCompanyName().PHP_EOL;
                    }

                    if($entity->getFirstName()) {
                        $address .= ($entity->getAcademicTitle() ? $entity->getAcademicTitle().' ' : '').$entity->getFirstName().' '.$entity->getLastName().PHP_EOL;
                    }

                    if($company && $entity->getEmployments()[0]->getRole()) {
                        $address .= $entity->getEmployments()[0]->getRole().PHP_EOL;
                    }

                    if($company && $company->getStreet()) {
                        $address .= $company->getStreet().PHP_EOL;
                        $address .= $company->getZipCode().' '.$company->getCity().PHP_EOL;
                    } else if ($entity->getStreet()) {
                        $address .= $entity->getStreet().PHP_EOL;
                        $address .= $entity->getZipCode().' '.$entity->getCity().PHP_EOL;
                    }

                    if($entity->getEmail()) {
                        $address .= $entity->getEmail().PHP_EOL;
                    } else if ($company && $company->getStreet()) {
                        $address .= $company->getEmail().PHP_EOL;
                    }

                    if($company && $company->getWebsite()) {
                        $address .= $company->getWebsite().PHP_EOL;
                    } else if ($entity->getStreet()) {
                        $address .= $entity->getWebsite().PHP_EOL;
                    }

                    $entities[] = trim($address);
                }
                $sheet->setCellValue($columns['Kontakte'].$row, implode(PHP_EOL.PHP_EOL, $entities));

                /*$entities = [];
                foreach((PvTrans::trans($region, 'contacts', $locale) ?: []) as $entity) {
                    $contact = '';

                    if(isset($entity['name']) && $entity['name']) {
                        $contact.= $entity['name'].PHP_EOL;
                    }

                    if(isset($entity['firstName']) && isset($entity['lastName']) && $entity['firstName'] && $entity['lastName']) {

                        if(isset($entity['title']) && $entity['title']) {
                            $contact.= $entity['title'].' ';
                        }

                        $contact.= $entity['firstName'].' '.$entity['lastName'].PHP_EOL;
                    }

                    if(isset($entity['role']) && $entity['role']) {
                        $contact.= $entity['role'].PHP_EOL;
                    }

                    if(isset($entity['street']) && $entity['street']) {
                        $contact.= $entity['street'].PHP_EOL;
                    }

                    if(isset($entity['zipCode']) && isset($entity['city']) && $entity['zipCode'] && $entity['city']) {
                        $contact.= $entity['zipCode'].' '.$entity['city'].PHP_EOL;
                    }

                    if(isset($entity['phone']) && $entity['phone']) {
                        $contact.= $entity['phone'].PHP_EOL;
                    }

                    if(isset($entity['email']) && $entity['email']) {
                        $contact.= $entity['email'].PHP_EOL;
                    }

                    if(isset($entity['website']) && $entity['website']) {
                        $contact.= $entity['website'].PHP_EOL;
                    }

                    if(!trim($contact)) {
                        continue;
                    }

                    $entities[] = $contact;
                }
                $sheet->setCellValue($columns['Kontakte'].$row, implode(PHP_EOL.PHP_EOL, $entities));*/

                $row++;
            }

        }

        $writer = new Xlsx($spreadsheet);

        $extension = 'xlsx';
        $fileName = 'Regionen-'.date('Y-m-d_H-i-s').'.'.$extension;

        $tmpFile = tempnam(sys_get_temp_dir(), $fileName);

        $writer->save($tmpFile);

        $response = $this->file($tmpFile, $fileName, ResponseHeaderBag::DISPOSITION_ATTACHMENT);

        $response->deleteFileAfterSend(true);

        return $response;
    }
    
}