<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use OpenApi\Attributes as OA;

#[ORM\Table(name: 'pv_financial_support_collection')]
#[ORM\Entity(repositoryClass: 'App\Repository\FinancialSupportCollectionRepository')]
class FinancialSupportCollection
{

    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[Groups(['id', 'financial_support_collection'])]
    private $id;

    #[ORM\Column(name: 'is_dynamic', type: 'boolean')]
    #[Groups(['financial_support_collection'])]
    private $isDynamic;

    #[ORM\Column(name: 'created_at', type: 'datetime')]
    #[Groups(['financial_support_collection'])]
    private $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime', nullable: true)]
    #[Groups(['financial_support_collection'])]
    private $updatedAt;

    #[ORM\Column(name: 'title', type: 'text', nullable: true)]
    #[Groups(['financial_support_collection'])]
    private $title;

    #[ORM\Column(name: 'description', type: 'text', nullable: true)]
    #[Groups(['financial_support_collection'])]
    private $description;

    #[ORM\Column(name: 'selection', type: 'json')]
    #[Groups(['financial_support_collection'])]
    #[OA\Property(type: 'array', items: new OA\Items(
        properties: [
            new OA\Property(property: 'id', type: 'integer'),
        ],
        type: 'object'
    ))]
    private $selection = [];

    #[ORM\Column(name: 'filters', type: 'json')]
    #[Groups(['financial_support_collection'])]
    #[OA\Property(type: 'array', items: new OA\Items(
        properties: [
            new OA\Property(property: 'type', type: 'string'),
            new OA\Property(property: 'value', type: 'string')
        ],
        type: 'object'
    ))]
    private $filters = [];

    public function getId()
    {
        return $this->id;
    }

    public function setIsDynamic($isDynamic)
    {
        $this->isDynamic = $isDynamic;

        return $this;
    }

    public function getIsDynamic()
    {
        return $this->isDynamic;
    }

    public function setCreatedAt($createdAt)
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    public function setUpdatedAt($updatedAt)
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function getUpdatedAt()
    {
        return $this->updatedAt;
    }

    public function setTitle($title)
    {
        $this->title = $title;

        return $this;
    }

    public function getTitle()
    {
        return $this->title;
    }

    public function setDescription($description)
    {
        $this->description = $description;

        return $this;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function setSelection($selection)
    {
        $this->selection = $selection;

        return $this;
    }

    public function getSelection()
    {
        return $this->selection;
    }

    public function setFilters($filters)
    {
        $this->filters = $filters;

        return $this;
    }

    public function getFilters()
    {
        return $this->filters;
    }
}

