<?php
use spriebsch\filesystem\Directory as Folder;
use spriebsch\filesystem\Filesystem;
use spriebsch\filesystem\ExistingDirectory;
use spriebsch\filesystem\FakeDirectory;

function migrate(Folder $dir, ?Folder $optional, Filesystem $item, Other $other): Filesystem
{
    $dir->exists('file');
    $optional?->allFiles();
    (new FakeDirectory('/tmp'))->allFilesRecursively();
    ExistingDirectory::from('/tmp')->deleteAllFiles();
    $dir->subdirectory('child')->deleteAllFilesAndDirectoriesRecursively();
    Filesystem::from('/tmp')->allFiles();
    $item->exists('file');
    $other->exists('file');
    return $item;
}
class Other
{
    public function exists(string $name): bool { return true; }
}
