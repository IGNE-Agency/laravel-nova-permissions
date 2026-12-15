<?php

declare(strict_types=1);

namespace Igne\NovaPermissions\Tree;

use BackedEnum;
use Igne\Permissions\Contracts\HasLabel;
use Igne\Permissions\Contracts\PermissionActionEnum;
use Igne\Permissions\Contracts\ScopeEnum;
use Igne\Permissions\Contracts\SpaceEnum;
use Igne\Permissions\PermissionRegistry;
use Igne\Permissions\Permissions;
use Igne\Permissions\Subject;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Every permission name, grouped space → subject → action and scope, with labels: from HasLabel
 * on the space enum, the subject and the action and scope enums, or else the key as a headline.
 */
final readonly class PermissionTree
{
    public function __construct(private PermissionRegistry $registry) {}

    /**
     * @return list<TreeSpace>
     */
    public function spaces(): array
    {
        return array_values(array_filter(
            array_map($this->space(...), $this->registry->spacesAndNone()),
            static fn (TreeSpace $space): bool => $space->subjects !== [],
        ));
    }

    /**
     * Every name in the tree, in tree order.
     *
     * @return list<string>
     */
    public function names(): array
    {
        return array_merge(...array_map(static fn (TreeSpace $space): array => $space->names(), $this->spaces()));
    }

    private function space(?SpaceEnum $space): TreeSpace
    {
        $subjects = array_values(array_map(
            fn (Subject $subject): TreeSubject => $this->subject($subject, $space),
            array_filter($this->registry->subjects(), static fn (Subject $subject): bool => $subject->rendersIn($space)),
        ));

        if ($space === null) {
            return new TreeSpace(TreeSpace::NONE, __('nova-permissions::tree.no_space'), $subjects);
        }

        $access = new TreeSubject(Permissions::ACCESS, __('nova-permissions::tree.access'), '', [
            new TreePermission($this->registry->accessName($space), __('nova-permissions::tree.access'), null, null),
        ]);

        return new TreeSpace((string) $space->value, self::label($space, $space->spacePrefix()), [$access, ...$subjects]);
    }

    private function subject(Subject $subject, ?SpaceEnum $space): TreeSubject
    {
        $labelled = $this->labelled($subject);

        return new TreeSubject(
            $subject->id(),
            $labelled?->label() ?? Str::headline($subject->key()),
            $labelled?->description() ?? '',
            $this->permissions($subject, $space),
        );
    }

    /**
     * @return list<TreePermission>
     */
    private function permissions(Subject $subject, ?SpaceEnum $space): array
    {
        if ($subject->actions() === []) {
            $label = $this->labelled($subject)?->label() ?? Str::headline($subject->key());

            return [new TreePermission($this->registry->name($subject, null, $space), $label, null, null)];
        }

        $permissions = [];

        foreach ($subject->actions() as $action) {
            $actionLabel = self::label($action, (string) $action->value);
            $permissions[] = new TreePermission($this->registry->name($subject, $action, $space), $actionLabel, (string) $action->value, null);

            foreach ($subject->isScoped($action) ? $subject->scopes() : [] as $scope) {
                $permissions[] = $this->scoped($subject, $action, $space, $scope, $actionLabel);
            }
        }

        return $permissions;
    }

    private function scoped(Subject $subject, PermissionActionEnum $action, ?SpaceEnum $space, ScopeEnum $scope, string $actionLabel): TreePermission
    {
        return new TreePermission(
            $this->registry->name($subject, $action, $space, $scope),
            __('nova-permissions::tree.scoped', ['action' => $actionLabel, 'scope' => self::label($scope, (string) $scope->value)]),
            (string) $action->value,
            (string) $scope->value,
        );
    }

    /**
     * The subject's labels: the enum case, or an instance of a class that needs no constructor
     * arguments. Null when the subject has no labels.
     */
    private function labelled(Subject $subject): ?HasLabel
    {
        $type = $subject->type();

        if (! is_a($type, HasLabel::class, true)) {
            return null;
        }

        if (is_a($type, BackedEnum::class, true)) {
            $case = collect($type::cases())->first(static fn (BackedEnum $case): bool => (string) $case->value === $subject->key());

            return $case instanceof HasLabel ? $case : null;
        }

        $reflection = new ReflectionClass($type);

        if (! $reflection->isInstantiable() || ($reflection->getConstructor()?->getNumberOfRequiredParameters() ?? 0) > 0) {
            return null;
        }

        return $reflection->newInstance();
    }

    private static function label(BackedEnum $case, string $fallback): string
    {
        return $case instanceof HasLabel ? $case->label() : Str::headline($fallback);
    }
}
