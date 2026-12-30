<?php

namespace App\Service;

use App\Entity\Agent;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

class Templater
{
    public function __construct(
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $rootDir,
        private readonly Filesystem $filesystem
    ) {
    }

    public function getTemplate(string $templateName): string
    {
        $path = $this->rootDir.'/text-files/'.$templateName;

        if ($this->filesystem->exists($path)) {
            return (string) file_get_contents($path);
        }

        return 'File not found';
    }

    public function replaceAgentTemplate(
        string $templateName,
        Agent $agent
    ): string {
        $template = $this->getTemplate($templateName);

        $replacements = [
            '{agent_nick}' => $agent->getNickname(),
            '{agent_name}' => \in_array($agent->getRealName(), [null, '', '0'], true) ? 'Desconocido' : $agent->getRealName(),
            '{faction}' => $agent->getFaction()?->getName(),
            '{lat}' => \in_array($agent->getLat(), [null, '', '0'], true) ? 'Desconocida' : $agent->getLat(),
            '{lon}' => $agent->getLon(),
            '{gmap_link}' => (null !== $agent->getLat() && '' !== $agent->getLat()) ? sprintf(
                '[gmap](https://www.google.com/maps/@%s,%s,17z)',
                $agent->getLat(),
                $agent->getLon()
            ) : '',
            '{intel_link}' => (null !== $agent->getLat() && '' !== $agent->getLat()) ? sprintf(
                '[intel](https://intel.ingress.com/intel?ll=%s,%s&z=17)',
                $agent->getLat(),
                $agent->getLon()
            ) : '',
            '{osm_link}' => (null !== $agent->getLat() && '' !== $agent->getLat()) ? sprintf(
                '[osm](https://www.openstreetmap.org/?mlat=%s&mlon=%s#map=10/%s/%s)',
                $agent->getLat(),
                $agent->getLon(),
                $agent->getLat(),
                $agent->getLon()
            ) : '',
        ];

        foreach ($replacements as $search => $replacement) {
            $template = str_replace($search, (string) $replacement, $template);
        }

        return $template;
    }
}
