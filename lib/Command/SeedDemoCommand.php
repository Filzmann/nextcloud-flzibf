<?php

declare(strict_types=1);

namespace OCA\Flzibf\Command;

use OCA\Flzibf\Service\IbfDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Stellt den sicheren IBF-Demo-Pack (synthetische Daten + Demokonto) für automatisierte Staging-Setups bereit. */
final class SeedDemoCommand extends Command {
    public function __construct(private IbfDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }

    protected function configure(): void {
        $this->setName('flzibf:demo:seed')
            ->setDescription($this->t('Erzeugt wiederholbar synthetische Demo-Fortbildungen, -Termine und -Anmeldungen samt Demokonto.'));
    }

    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->install();
        $output->writeln(sprintf(
            '<info>%d Fortbildungen, %d Termine und %d Anmeldungen sind als Demo verfügbar.</info>',
            $result['fortbildungen'],
            $result['termine'],
            $result['anmeldungen'],
        ));
        return self::SUCCESS;
    }
}
