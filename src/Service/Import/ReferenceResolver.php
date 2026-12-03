<?php

namespace App\Service\Import;

use App\Entity\Archetype;
use App\Entity\CardAttribute;
use App\Entity\Category;
use App\Entity\Format;
use App\Entity\LinkArrow;
use App\Entity\Rarity;
use App\Entity\Set;
use App\Entity\SubCategory;
use App\Entity\SubType;
use App\Entity\Type;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;
use function Symfony\Component\String\u;

/**
 * Get or create the reference entities, kept in memory and reloaded after each EntityManager clear
 */
class ReferenceResolver
{
    private const NAME_FR = [
        Category::class => [
            "monster" => "Monstre", "spell" => "Magie", "trap" => "Piège", "token" => "Jeton",
        ],
        SubCategory::class => [
            "fusion" => "Fusion", "synchro" => "Synchro", "xyz" => "Xyz", "ritual" => "Rituel", "link" => "Lien",
            "normal" => "Normal", "quick-play" => "Jeu-Rapide", "continuous" => "Continu", "field" => "Terrain",
            "equip" => "Équipement", "counter" => "Contre-Piège",
        ],
        Type::class => [
            "aqua" => "Aqua", "beast" => "Bête", "beast-warrior" => "Bête-Guerrier", "creator-god" => "Dieu Créateur",
            "cyberse" => "Cyberse", "dinosaur" => "Dinosaure", "divine-beast" => "Bête Divine", "dragon" => "Dragon",
            "fairy" => "Elfe", "fiend" => "Démon", "fish" => "Poisson", "illusion" => "Illusion", "insect" => "Insecte",
            "machine" => "Machine", "plant" => "Plante", "psychic" => "Psychique", "pyro" => "Pyro",
            "reptile" => "Reptile", "rock" => "Rocher", "sea-serpent" => "Serpent de Mer", "spellcaster" => "Magicien",
            "thunder" => "Tonnerre", "warrior" => "Guerrier", "winged-beast" => "Bête Ailée", "wyrm" => "Wyrm",
            "zombie" => "Zombie",
        ],
        SubType::class => [
            "tuner" => "Syntoniseur", "flip" => "Flip", "gemini" => "Gémeau", "spirit" => "Spirit", "toon" => "Toon",
            "union" => "Union",
        ],
        CardAttribute::class => [
            "dark" => "Ténèbres", "earth" => "Terre", "light" => "Lumière", "water" => "Eau", "wind" => "Vent",
            "fire" => "Feu", "divine" => "Divin",
        ],
        LinkArrow::class => [
            "top" => "Haut", "bottom" => "Bas", "left" => "Gauche", "right" => "Droite", "top-left" => "Haut-Gauche",
            "top-right" => "Haut-Droite", "bottom-left" => "Bas-Gauche", "bottom-right" => "Bas-Droite",
        ],
    ];

    /**
     * @var array<class-string, array<string, object>>
     */
    private array $cache = [];
    private array $missingTranslations = [];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly SluggerInterface $slugger
    )
    {
    }

    public function slugify(string $value): string
    {
        return $this->slugger->slug($value)->lower()->toString();
    }

    public function clear(): void
    {
        $this->cache = [];
    }

    /**
     * @return string[] reference names without french name, to add in NAME_FR
     */
    public function getMissingTranslations(): array
    {
        return array_values($this->missingTranslations);
    }

    public function getCategory(string $name): Category
    {
        return $this->getBySlug(Category::class, $name);
    }

    public function getSubCategory(Category $category, string $name): SubCategory
    {
        $subCategory = $this->getBySlug(SubCategory::class, $name);
        $category->addSubCategory($subCategory);
        return $subCategory;
    }

    public function getType(string $name): Type
    {
        return $this->getBySlug(Type::class, $name);
    }

    public function getSubType(string $name): SubType
    {
        return $this->getBySlug(SubType::class, $name);
    }

    public function getAttribute(string $name): CardAttribute
    {
        return $this->getBySlug(CardAttribute::class, $name);
    }

    public function getArchetype(string $name): Archetype
    {
        return $this->getBySlug(Archetype::class, $name);
    }

    public function getLinkArrow(string $name): LinkArrow
    {
        return $this->getBySlug(LinkArrow::class, $name);
    }

    public function getFormat(string $name): Format
    {
        return $this->getBySlug(Format::class, $name);
    }

    public function getRarity(string $name, ?string $code): Rarity
    {
        $rarity = $this->getBySlug(Rarity::class, $name);
        if ($rarity->getCode() === NULL && $code !== NULL) {
            $rarity->setCode($code);
        }
        return $rarity;
    }

    /**
     * Set name is unique in a case and accent insensitive collation
     */
    public function findSet(string $name): ?Set
    {
        $this->load(Set::class);
        return $this->cache[Set::class][$this->getSetKey($name)] ?? NULL;
    }

    public function getSet(string $name, string $code): Set
    {
        $set = $this->findSet($name);
        if ($set === NULL) {
            $set = (new Set())->setName($name)->setSlugName($this->slugify($name))->setCode($code);
            $this->em->persist($set);
            $this->cache[Set::class][$this->getSetKey($name)] = $set;
        }
        return $set;
    }

    /**
     * @return bool TRUE when the Set is created or changed
     */
    public function upsertSet(string $name, string $code, ?int $nbCard, ?string $releaseDate): bool
    {
        $isNew = $this->findSet($name) === NULL;
        $set = $this->getSet($name, $code);
        $date = $releaseDate === NULL ? NULL : new DateTime($releaseDate);
        $isChanged = $set->getCode() !== $code || $set->getNbCard() !== $nbCard
            || $set->getReleaseDate()?->format("Y-m-d") !== $date?->format("Y-m-d");
        if ($isChanged === TRUE) {
            $set->setCode($code)->setNbCard($nbCard)->setReleaseDate($date);
        }
        return $isNew || $isChanged;
    }

    private function getSetKey(string $name): string
    {
        return u($name)->ascii()->lower()->trim()->toString();
    }

    /**
     * @template T of object
     * @param class-string<T> $className
     * @return T
     */
    private function getBySlug(string $className, string $name): object
    {
        $this->load($className);
        $slug = $this->slugify($name);
        $isTranslated = isset(self::NAME_FR[$className]);
        $entity = $this->cache[$className][$slug] ?? NULL;
        if ($entity === NULL) {
            $entity = $isTranslated === TRUE
                ? (new $className())->setNameEn($name)->setSlugNameEn($slug)
                : (new $className())->setName($name)->setSlugName($slug);
            $this->em->persist($entity);
            $this->cache[$className][$slug] = $entity;
        }
        if ($isTranslated === TRUE && $entity->getSlugNameFr() === NULL) {
            $nameFr = self::NAME_FR[$className][$slug] ?? NULL;
            if ($nameFr === NULL) {
                $this->missingTranslations[$className . $slug] = sprintf("%s \"%s\" has no french name", substr(strrchr($className, "\\"), 1), $name);
            } else {
                $entity->setNameFr($nameFr)->setSlugNameFr($this->slugify($nameFr));
            }
        }
        return $entity;
    }

    private function load(string $className): void
    {
        if (isset($this->cache[$className]) === TRUE) {
            return;
        }
        $this->cache[$className] = [];
        foreach ($this->em->getRepository($className)->findAll() as $entity) {
            $key = match (TRUE) {
                $className === Set::class => $this->getSetKey($entity->getName()),
                isset(self::NAME_FR[$className]) => $entity->getSlugNameEn(),
                default => $entity->getSlugName(),
            };
            $this->cache[$className][$key] = $entity;
        }
    }
}
