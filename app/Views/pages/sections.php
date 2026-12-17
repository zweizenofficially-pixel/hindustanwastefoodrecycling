<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= \App\Libraries\Sections::render($sections, $page) ?>
<?= $this->endSection() ?>
