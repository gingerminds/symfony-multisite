<?php

declare(strict_types=1);

namespace Gingerminds\MultisiteBundle\Entity\Site;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\KeyManagement\Bridge\DoctrineOrm\Attribute\Encrypted;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Google Drive front translations file of a BaseSite and its encrypted service account credentials.
 */
trait SiteGoogleDriveTrait
{
    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    protected ?string $googleDriveFileId = null;

    /**
     * @var array<string, mixed>|null
     */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    #[Encrypted(key: SiteInterface::GOOGLE_CREDENTIALS_KEY)]
    protected ?array $googleServiceAccountCredentials = null;

    public function getGoogleDriveFileId(): ?string
    {
        return $this->googleDriveFileId;
    }

    public function setGoogleDriveFileId(?string $fileId): void
    {
        $this->googleDriveFileId = null === $fileId || '' === trim($fileId) ? null : trim($fileId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getGoogleCredentials(): ?array
    {
        return $this->googleServiceAccountCredentials;
    }

    /**
     * @param array<string, mixed>|null $credentials
     */
    public function setGoogleCredentials(?array $credentials): void
    {
        $this->googleServiceAccountCredentials = [] === $credentials ? null : $credentials;
    }

    public function hasGoogleCredentials(): bool
    {
        return null !== $this->googleServiceAccountCredentials;
    }
}
