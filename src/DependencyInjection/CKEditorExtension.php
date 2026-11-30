<?php

namespace Mati365\CKEditor5Symfony\DependencyInjection;

use Symfony\Component\DependencyInjection\{Loader, ContainerBuilder};
use Symfony\Component\DependencyInjection\Extension\{Extension, PrependExtensionInterface};
use Symfony\Component\Config\FileLocator;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Mati365\CKEditor5Symfony\Service\ConfigManager;

/**
 * CKEditor 5 Symfony Extension.
 */
final class CKEditorExtension extends Extension implements PrependExtensionInterface
{
    #[\Override]
    public function getAlias(): string
    {
        return 'ckeditor5';
    }

    /**
     * Loads the CKEditor 5 configuration into the service container.
     */
    #[\Override]
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new Loader\PhpFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.php');

        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container
            ->getDefinition(ConfigManager::class)
            ->addArgument($config);
    }

    /**
     * Prepends configuration to enable Asset Mapper integration if available.
     */
    #[\Override]
    public function prepend(ContainerBuilder $container): void
    {
        if ($this->isAssetMapperAvailable($container)) {
            $container->prependExtensionConfig('framework', [
                'asset_mapper' => [
                    'paths' => [
                        __DIR__ . '/../../npm_package/dist' => '@mati365/ckeditor5-symfony',
                    ],
                    'importmap_script_attributes' => [
                        'data-turbo-track' => 'reload',
                    ],
                ],
            ]);
        }

        if ($container->hasExtension('twig')) {
            $templatesPath = \dirname(__DIR__, 2) . '/templates';
            $container->prependExtensionConfig('twig', [
                'paths' => [
                    $templatesPath => 'CKEditor5',
                ],
                'form_themes' => [
                    '@CKEditor5/cke5_form_type.html.twig',
                ],
            ]);
        }

        $container->prependExtensionConfig('ckeditor5', require __DIR__ . '/DefaultConfiguration.php');
    }

    /**
     * Checks if the Asset Mapper component is available.
     */
    private function isAssetMapperAvailable(ContainerBuilder $container): bool
    {
        if (!interface_exists(AssetMapperInterface::class)) {
            return false;
        }

        $bundlesMetadata = $container->getParameter('kernel.bundles_metadata');

        if (!is_array($bundlesMetadata) || !isset($bundlesMetadata['FrameworkBundle']) || !is_array($bundlesMetadata['FrameworkBundle'])) {
            return false;
        }

        // Symfony 8.2+: the AssetMapper configuration lives in the standalone AssetMapperBundle.
        if (isset($bundlesMetadata['AssetMapperBundle'])) {
            return true;
        }

        // Symfony < 8.2: FrameworkBundle 6.3+ provided the AssetMapper configuration.
        return is_file((string) $bundlesMetadata['FrameworkBundle']['path'] . '/Resources/config/asset_mapper.php');
    }
}
