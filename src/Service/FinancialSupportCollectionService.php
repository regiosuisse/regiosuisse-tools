<?php

namespace App\Service;

use App\Entity\FinancialSupportCollection;
use Doctrine\ORM\EntityManagerInterface;

class FinancialSupportCollectionService {

    protected $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    public function validateFields($payload, $fields = [])
    {
        foreach($fields as $field) {
            if(!array_key_exists($field, $payload)) {
                return [
                    [
                        'field' => $field,
                    ]
                ];
            }
        }

        return true;
    }

    public function validateFinancialSupportCollectionPayload($payload)
    {
        if(($errors = $this->validateFields($payload, [
            'title',
            'isDynamic',
            'description',
            'selection',
            'filters',
        ])) !== true) {
            return $errors;
        }

        return true;
    }

    public function createFinancialSupportCollection($payload)
    {
        $financialSupportCollection = new FinancialSupportCollection();

        $financialSupportCollection->setCreatedAt(new \DateTime());

        $financialSupportCollection = $this->applyFinancialSupportCollectionPayload($payload, $financialSupportCollection);

        $this->em->persist($financialSupportCollection);
        $this->em->flush();

        return $financialSupportCollection;
    }

    public function updateFinancialSupportCollection($financialSupportCollection, $payload)
    {
        $financialSupportCollection->setUpdatedAt(new \DateTime());

        $financialSupportCollection = $this->applyFinancialSupportCollectionPayload($payload, $financialSupportCollection);

        $this->em->persist($financialSupportCollection);
        $this->em->flush();

        return $financialSupportCollection;
    }

    public function deleteFinancialSupportCollection($financialSupportCollection)
    {
        $this->em->remove($financialSupportCollection);
        $this->em->flush();

        return $financialSupportCollection;
    }

    public function applyFinancialSupportCollectionPayload($payload, FinancialSupportCollection $financialSupportCollection)
    {
        $financialSupportCollection
            ->setIsDynamic($payload['isDynamic'])
            ->setTitle($payload['title'])
            ->setDescription($payload['description'])
            ->setSelection($payload['selection'] ?: [])
            ->setFilters($payload['filters'] ?: [])
        ;

        return $financialSupportCollection;
    }

}
