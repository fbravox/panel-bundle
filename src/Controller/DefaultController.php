<?php

declare(strict_types=1);

/*
 * This file is part of the Novo SGA project.
 *
 * (c) Rogerio Lino <rogeriolino@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Novosga\PanelBundle\Controller;

use Exception;
use Novosga\Entity\PainelInterface;
use Novosga\Entity\UsuarioInterface;
use Novosga\PanelBundle\Form\PainelFormType;
use Novosga\PanelBundle\Form\ServicosTransformer;
use Novosga\PanelBundle\NovosgaPanelBundle;
use Novosga\PanelBundle\Service\PainelConfigurationPublisherInterface;
use Novosga\Repository\ServicoUnidadeRepositoryInterface;
use Novosga\Service\PainelServiceInterface;
use Novosga\Settings\PainelSettings;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * @author Rogerio Lino <rogeriolino@gmail.com>
 */
#[Route('/', name: 'novosga_panel_')]
class DefaultController extends AbstractController
{
    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(PainelServiceInterface $service): Response
    {
        /** @var UsuarioInterface */
        $usuario = $this->getUser();
        $unidade = $usuario->getLotacao()->getUnidade();

        $paineis = $service->findByUnidade($unidade);

        return $this->render('@NovosgaPanel/default/index.html.twig', [
            'paineis' => $paineis,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function add(
        Request $request,
        PainelServiceInterface $service,
        TranslatorInterface $translator,
        ?PainelConfigurationPublisherInterface $publisher = null,
    ): Response {
        /** @var UsuarioInterface */
        $usuario = $this->getUser();
        $unidade = $usuario->getLotacao()->getUnidade();

        $entity = $service->build()->setUnidade($unidade);

        return $this->form($request, $service, $translator, $entity, $publisher);
    }

    #[Route('/{id}/edit', name: 'edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        PainelServiceInterface $service,
        TranslatorInterface $translator,
        int $id,
        ?PainelConfigurationPublisherInterface $publisher = null,
    ): Response {
        /** @var UsuarioInterface */
        $usuario = $this->getUser();
        $unidade = $usuario->getLotacao()->getUnidade();

        /** @var PainelInterface|null */
        $entity = $service->getById($id);
        if (!$entity || $entity->getUnidade()?->getId() !== $unidade->getId()) {
            throw $this->createNotFoundException();
        }

        return $this->form($request, $service, $translator, $entity, $publisher);
    }

    #[Route('/{id}/copy', name: 'copy', methods: ['POST'])]
    public function copy(
        Request $request,
        PainelServiceInterface $service,
        ServicoUnidadeRepositoryInterface $servicoUnidadeRepository,
        ServicosTransformer $transformer,
        int $id,
    ): Response {
        /** @var UsuarioInterface */
        $usuario = $this->getUser();
        $unidade = $usuario->getLotacao()->getUnidade();
        $source = $service->getById($id);

        if (!$source || $source->getUnidade()?->getId() !== $unidade->getId()) {
            throw $this->createNotFoundException();
        }

        if ($this->isCsrfTokenValid('copy-painel-' . $id, $request->request->get('_token'))) {
            $copy = $service->build()
                ->setUnidade($unidade)
                ->setNome(mb_substr((string) $source->getNome() . ' (cópia)', 0, 255));

            $selectedIds = [];
            foreach ($source->getServicos() as $painelServico) {
                $servicoId = $painelServico->getServico()?->getId();
                if ($servicoId !== null) {
                    $selectedIds[$servicoId] = true;
                }
            }

            $selectedServices = array_values(array_filter(
                $servicoUnidadeRepository->getAll($unidade),
                static fn ($servicoUnidade): bool => isset($selectedIds[$servicoUnidade->getServico()?->getId()]),
            ));

            foreach ($transformer->reverseTransform($selectedServices) as $painelServico) {
                $copy->addServico($painelServico);
            }

            $service->save($copy);
            $service->saveSettings($copy, $service->loadSettings($source));
            $this->addFlash('success', 'Painel copiado com sucesso.');

            return $this->redirectToRoute('novosga_panel_edit', ['id' => $copy->getId()]);
        }

        return $this->redirectToRoute('novosga_panel_index');
    }

    #[Route('/{id}/delete', name: 'delete', methods: ['POST'])]
    public function delete(
        Request $request,
        PainelServiceInterface $service,
        int $id,
    ): Response {
        /** @var UsuarioInterface */
        $usuario = $this->getUser();
        $unidade = $usuario->getLotacao()->getUnidade();

        /** @var PainelInterface|null */
        $entity = $service->getById($id);
        if (!$entity || $entity->getUnidade()?->getId() !== $unidade->getId()) {
            throw $this->createNotFoundException();
        }

        if ($this->isCsrfTokenValid('delete-painel-' . $id, $request->request->get('_token'))) {
            $service->remove($entity);
        }

        return $this->redirectToRoute('novosga_panel_index');
    }

    private function form(
        Request $request,
        PainelServiceInterface $service,
        TranslatorInterface $translator,
        PainelInterface $entity,
        ?PainelConfigurationPublisherInterface $publisher,
    ): Response {
        $existingSettings = $entity->getId()
            ? $service->loadSettings($entity)
            : new PainelSettings();

        $form = $this
            ->createForm(PainelFormType::class, $entity, ['painel_settings' => $existingSettings])
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $service->save($entity);

                $config = $form->get('configuracao')->getData();
                if (!is_array($config)) {
                    $config = PainelSettings::DEFAULT_CONFIG;
                }

                $voice = is_array($config['voice'] ?? null) ? $config['voice'] : [];
                $voice['volume'] = max(0, min(100, (int) $form->get('configuracao')->get('voiceVolume')->getData())) / 100;
                $voiceComponents = is_array($voice['components'] ?? null)
                    ? $voice['components']
                    : PainelSettings::DEFAULT_VOICE_COMPONENTS;
                $voiceComponents = array_values(array_filter(
                    array_slice($voiceComponents, 0, 16),
                    static fn (mixed $component): bool => is_string($component)
                        && in_array($component, PainelSettings::VOICE_COMPONENTS, true),
                ));
                $voice['components'] = $voiceComponents !== []
                    ? $voiceComponents
                    : PainelSettings::DEFAULT_VOICE_COMPONENTS;
                $config['voice'] = $voice;

                $painelSettings = new PainelSettings(
                    logo: (string) ($form->get('logo')->getData() ?? ''),
                    corFundoDestaque: (string) ($form->get('corFundoDestaque')->getData() ?? ''),
                    corFundoRodape: (string) ($form->get('corFundoRodape')->getData() ?? ''),
                    corFundoHistorico: (string) ($form->get('corFundoHistorico')->getData() ?? ''),
                    corFundoRelogio: (string) ($form->get('corFundoRelogio')->getData() ?? ''),
                    configuracao: $config,
                );
                $service->saveSettings($entity, $painelSettings);
                $publisher?->configurationChanged($entity);

                $this->addFlash('success', $translator->trans(
                    'label.add_success',
                    [],
                    NovosgaPanelBundle::getDomain(),
                ));

                return $this->redirectToRoute('novosga_panel_edit', [
                    'id' => $entity->getId(),
                ]);
            } catch (Exception $e) {
                $this->addFlash('error', $e->getMessage());
            }
        }

        return $this->render('@NovosgaPanel/default/form.html.twig', [
            'entity' => $entity,
            'form' => $form,
        ]);
    }
}
