<?php

declare(strict_types=1);

namespace App\Common\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\MappedSuperclass]
abstract class BaseEntity
{
    #[ORM\Id]
    #[ORM\Column(length: 36)]
    private string $id;

    protected function __construct()
    {
        $this->id = Uuid::v7()->toRfc4122();
    }

    final public function getId(): string
    {
        return $this->id;
    }
}
