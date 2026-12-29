<?php

// What Xmf\Module\Page and Xmf\Module\Submission use of the XOOPS core.

class XoopsTpl
{
    /** @param array<string, mixed>|string $tpl_var */
    public function assign($tpl_var, mixed $value = null): static {}
}

class xos_opal_Theme
{
    /** @param array<string, string> $attributes */
    public function addScript(string $src = '', array $attributes = [], string $content = '', string $name = ''): void {}

    /** @param array<string, string> $attributes */
    public function addStylesheet(string $src = '', array $attributes = [], string $content = '', string $name = ''): void {}
}

class XoopsSecurity
{
    public function check(bool $clearIfValid = true, string|false $token = false, string $name = 'XOOPS_TOKEN'): bool {}

    /** @return list<string>|string */
    public function getErrors(bool $ashtml = false): array|string {}
}
