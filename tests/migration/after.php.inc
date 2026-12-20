<?php
use spriebsch\filesystem\Directory as Folder;
use spriebsch\filesystem\Filesystem;
use spriebsch\filesystem\ExistingDirectory;
use spriebsch\filesystem\FakeDirectory;

function migrate(Folder $dir, ?Folder $optional, \spriebsch\filesystem\File|\spriebsch\filesystem\Directory $item, Other $other): \spriebsch\filesystem\File|\spriebsch\filesystem\Directory
{
    $dir->contains('file');
    $optional?->entries();
    (new FakeDirectory('/tmp'))->filesRecursively();
    ExistingDirectory::from('/tmp')->deleteFiles();
    $dir->subdirectory('child')->deleteRecursively();
    Filesystem::from('/tmp')->entries();
    $item->contains('file');
    $other->exists('file');
    return $item;
}
class Other
{
    public function exists(string $name): bool { return true; }
}
