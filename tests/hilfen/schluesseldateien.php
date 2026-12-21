<?php
// Schlüsseldateien mit Platzhaltern: Die Tests sprechen nur mit der Attrappe auf diesem Rechner. Nur diese Datei ist unter tests/ von
// der Schlüsselsuche ausgenommen (.gitleaks.toml); ein echter Schlüssel hat hier nichts verloren.

declare(strict_types=1);

const SCHLUESSELDATEI_MISTRAL = "<?php return 'test-schluessel-0123456789abcdef';";
const SCHLUESSELDATEI_CLAUDE = "<?php return 'sk-ant-test-0123456789abcdef';";
