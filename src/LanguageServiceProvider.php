<?php
/**
 * @package   a6booklet
 * @copyright Copyright (c)2026 Nicholas K. Dionysopoulos
 * @license   GNU General Public License version 3, or later
 */

namespace Dionysopoulos\A6Booklet;

use Joomla\Language\Language;
use Joomla\Language\Parser\IniParser;
use Joomla\Language\ParserRegistry;
use Joomla\Language\Text;
use Pimple\Container;
use Pimple\ServiceProviderInterface;

class LanguageServiceProvider implements ServiceProviderInterface
{
	public function register(Container $pimple): void
	{
		$pimple['language.path'] = __DIR__ . '/../bin';

		$pimple['language'] = function (Container $c) {
			$parserRegistry = new ParserRegistry();
			$parserRegistry->add(new IniParser());

			$langInstance = new class($parserRegistry, $c['language.path'], 'en-GB') extends Language {
				public function loadFile(string $filename, string $extension = 'joomla'): bool
				{
					return $this->loadLanguage($filename, $extension);
				}
			};

			$langInstance->loadFile($c['language.path'] . '/en-GB.ini');

			$detected = null;
			foreach (['LC_ALL', 'LC_MESSAGES', 'LANG'] as $env)
			{
				$val = getenv($env);
				if ($val)
				{
					if ($val === 'C')
					{
						$detected = 'en-US';
						break;
					}
					$val      = explode('.', $val)[0];
					$detected = str_replace('_', '-', $val);
					break;
				}
			}

			if (!$detected || $detected === 'en-GB')
			{
				$detected = 'en-GB';
			}

			if ($detected !== 'en-GB')
			{
				if (file_exists($c['language.path'] . '/' . $detected . '.ini'))
				{
					$langInstance->loadFile($c['language.path'] . '/' . $detected . '.ini', $detected);
				}
				else
				{
					$langPart = explode('-', $detected)[0];
					$files    = glob($c['language.path'] . '/' . $langPart . '-*.ini');

					if (!empty($files))
					{
						$detected = basename($files[0], '.ini');
						$langInstance->loadFile($c['language.path'] . '/' . $detected . '.ini', $detected);
					}
				}
			}

			return $langInstance;
		};

		$pimple['text'] = function (Container $c) {
			return new Text($c['language']);
		};
	}
}
