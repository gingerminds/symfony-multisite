<?php

declare(strict_types=1);

namespace Gingerminds\MultisiteBundle\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Gingerminds\CoreBundle\Entity\Permission\Permission;
use Gingerminds\CoreBundle\Entity\Role\Role;
use Gingerminds\CoreBundle\Entity\Security\ApiToken;
use Gingerminds\CoreBundle\Entity\User\Contributor;
use Gingerminds\MultisiteBundle\Entity\Language\Language;
use Gingerminds\MultisiteBundle\Entity\Site\Site;
use Gingerminds\MultisiteBundle\Tests\Application\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Small object mother for functional tests (wrapped in a rolled back
 * transaction by DAMADoctrineTestBundle).
 *
 * The entity manager is read from the registry at each call: since Symfony 8.2 a request of the
 * test client resets it, and a manager kept from setUp() would no longer be the repositories' one.
 */
final readonly class Fixtures
{
    public const string PASSWORD = 'password123';

    public function __construct(
        private ManagerRegistry $registry,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    private function entityManager(): EntityManagerInterface
    {
        $manager = $this->registry->getManager();
        \assert($manager instanceof EntityManagerInterface);

        return $manager;
    }

    public function permission(string $name): Permission
    {
        $permission = $this->entityManager()->getRepository(Permission::class)->findOneBy(['name' => $name]);

        if (null === $permission) {
            $permission = new Permission();
            $permission->setName($name);
            $this->entityManager()->persist($permission);
            $this->entityManager()->flush();
        }

        return $permission;
    }

    /**
     * @param list<string> $permissions
     */
    public function role(string $name, array $permissions = []): Role
    {
        $role = new Role();
        $role->setName($name);

        foreach ($permissions as $permission) {
            $role->addPermission($this->permission($permission));
        }

        $this->entityManager()->persist($role);
        $this->entityManager()->flush();

        return $role;
    }

    /**
     * @param list<string>    $permissions permissions granted through a dedicated role
     * @param list<Site>|null $sites       null: every site
     */
    public function user(string $email, array $permissions = [], bool $superAdmin = false, ?array $sites = null): User
    {
        $user = new User();
        $user->setEmail($email);
        $user->setAllSites(null === $sites);
        $user->setSites($sites ?? []);
        $user->setPassword($this->passwordHasher->hashPassword($user, self::PASSWORD));

        if ($superAdmin) {
            $user->addRoleEntity($this->role(User::SUPER_ADMIN_ROLE));
        } elseif ([] !== $permissions) {
            $user->addRoleEntity($this->role('Role of ' . $email, $permissions));
        }

        $contributor = new Contributor();
        $contributor->setFirstname('First');
        $contributor->setLastname(ucfirst(strtok($email, '@') ?: 'Last'));
        $contributor->setUser($user);

        $this->entityManager()->persist($user);
        $this->entityManager()->persist($contributor);
        $this->entityManager()->flush();

        return $user;
    }

    public function token(User $user): string
    {
        $plain = ApiToken::generatePlainToken();
        $this->entityManager()->persist(new ApiToken($user, 'test', $plain));
        $this->entityManager()->flush();

        return $plain;
    }

    public function language(string $iso, ?string $label = null): Language
    {
        $language = new Language();
        $language->setIso($iso);
        $language->setLabel($label ?? strtoupper($iso));
        $this->entityManager()->persist($language);
        $this->entityManager()->flush();

        return $language;
    }

    /**
     * @param list<Language> $languages
     */
    public function site(string $code, array $languages = [], ?Language $default = null, string $url = 'https://example.com'): Site
    {
        $site = new Site();
        $site->setCode($code);
        $site->setUrl($url);
        $site->setLanguages($languages);
        $site->setDefaultLanguage($default);
        $this->entityManager()->persist($site);
        $this->entityManager()->flush();

        return $site;
    }
}
