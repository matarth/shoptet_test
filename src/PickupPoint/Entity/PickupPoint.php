<?php

declare(strict_types=1);

namespace App\PickupPoint\Entity;

use App\PickupPoint\Enum\PickupPointStatusEnum;
use App\PickupPoint\Enum\PickupPointTypeEnum;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping\Column;
use Doctrine\ORM\Mapping\Entity;
use Doctrine\ORM\Mapping\GeneratedValue;
use Doctrine\ORM\Mapping\Id;
use Doctrine\ORM\Mapping\Table;
use Doctrine\ORM\Mapping\UniqueConstraint;

#[Entity]
#[Table(name: 'pickup_points')]
#[UniqueConstraint(
    name: 'carrier_externalId_country',
    columns: ['carrier', 'external_id', 'country']
)]
class PickupPoint
{
    #[Id]
    #[GeneratedValue]
    #[Column(type: Types::BIGINT, options: ['unsigned' => true])]
    private ?string $id = null;

    #[Column(length: 255)]
    private string $externalId;

    #[Column(length: 255)]
    private string $carrier;

    #[Column(length: 20, enumType: PickupPointTypeEnum::class)]
    private PickupPointTypeEnum $type;

    #[Column(length: 32, enumType: PickupPointStatusEnum::class)]
    private PickupPointStatusEnum $status;

    #[Column(length: 255)]
    private string $city;

    #[Column(length: 255)]
    private string $name;

    #[Column(length: 255)]
    private string $address;

    #[Column(length: 255)]
    private string $zipCode;

    #[Column(length: 2)]
    private string $country;

    #[Column(type: Types::DECIMAL, precision: 10, scale: 8)]
    private string $latitude;

    #[Column(type: Types::DECIMAL, precision: 11, scale: 8)]
    private string $longitude;

    #[Column(type: Types::TEXT, nullable: true)]
    private ?string $openingHours = null;

    #[Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function getExternalId(): string
    {
        return $this->externalId;
    }

    public function setExternalId(string $externalId): self
    {
        $this->externalId = $externalId;

        return $this;
    }

    public function getCarrier(): string
    {
        return $this->carrier;
    }

    public function setCarrier(string $carrier): self
    {
        $this->carrier = $carrier;

        return $this;
    }

    public function getType(): PickupPointTypeEnum
    {
        return $this->type;
    }

    public function setType(PickupPointTypeEnum $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getStatus(): PickupPointStatusEnum
    {
        return $this->status;
    }

    public function setStatus(PickupPointStatusEnum $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function setCity(string $city): self
    {
        $this->city = $city;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): self
    {
        $this->address = $address;

        return $this;
    }

    public function getZipCode(): string
    {
        return $this->zipCode;
    }

    public function setZipCode(string $zipCode): self
    {
        $this->zipCode = $zipCode;

        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): self
    {
        $this->country = $country;

        return $this;
    }

    public function getLatitude(): string
    {
        return $this->latitude;
    }

    public function setLatitude(string $latitude): self
    {
        $this->latitude = $latitude;

        return $this;
    }

    public function getLongitude(): string
    {
        return $this->longitude;
    }

    public function setLongitude(string $longitude): self
    {
        $this->longitude = $longitude;

        return $this;
    }

    public function getOpeningHours(): ?string
    {
        return $this->openingHours;
    }

    public function setOpeningHours(?string $openingHours): self
    {
        $this->openingHours = $openingHours;

        return $this;
    }

    public function getCreated(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreated(\DateTimeImmutable $created): self
    {
        $this->createdAt = $created;

        return $this;
    }
}
