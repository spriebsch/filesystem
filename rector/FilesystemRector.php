<?php declare(strict_types=1);

namespace spriebsch\filesystem\migration;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;
use Rector\Rector\AbstractRector;
use spriebsch\filesystem\Directory;
use spriebsch\filesystem\File;
use spriebsch\filesystem\Filesystem;

final class FilesystemRector extends AbstractRector
{
    private const METHODS = [
        'exists' => 'contains',
        'allfiles' => 'entries',
        'allfilesrecursively' => 'filesRecursively',
        'deleteallfiles' => 'deleteFiles',
        'deleteallfilesanddirectoriesrecursively' => 'deleteRecursively',
    ];

    public function getNodeTypes(): array
    {
        return [MethodCall::class, NullsafeMethodCall::class, Param::class, Property::class, FunctionLike::class];
    }

    public function refactor(Node $node): ?Node
    {
        if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
            return $this->renameCall($node);
        }

        $field = $node instanceof FunctionLike ? 'returnType' : 'type';
        $type = $node->$field;
        $name = $type instanceof NullableType ? $type->type : $type;

        if (!$name instanceof Name || !$this->isName($name, Filesystem::class)) {
            return null;
        }

        $types = [new FullyQualified(File::class), new FullyQualified(Directory::class)];

        if ($type instanceof NullableType) {
            $types[] = new Identifier('null');
        }

        $node->$field = new UnionType($types);

        return $node;
    }

    private function renameCall(MethodCall|NullsafeMethodCall $call): ?Node
    {
        if (!$call->name instanceof Identifier) {
            return null;
        }

        $newName = self::METHODS[strtolower($call->name->toString())] ?? null;

        if ($newName === null) {
            return null;
        }

        $receiver = TypeCombinator::removeNull($this->getType($call->var));
        if ((new ObjectType(Filesystem::class))->isSuperTypeOf($receiver)->yes()) {
            $call->name = new Identifier($newName);

            return $call;
        }

        $directory = new ObjectType(Directory::class);
        $entries = TypeCombinator::union($directory, new ObjectType(File::class));

        if (!$entries->isSuperTypeOf($receiver)->yes() || $directory->isSuperTypeOf($receiver)->no()) {
            return null;
        }

        $call->name = new Identifier($newName);

        return $call;
    }
}
