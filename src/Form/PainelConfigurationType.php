<?php

declare(strict_types=1);

namespace Novosga\PanelBundle\Form;

use Novosga\Settings\PainelSettings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Constraints\Regex;

final class PainelConfigurationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $config = is_array($options['data']) ? $options['data'] : PainelSettings::DEFAULT_CONFIG;

        $builder
            ->add('reconnectTime', TextType::class, self::field('Reconectar diariamente às', 'reconnectTime', [
                'attr' => ['type' => 'time', 'step' => 60],
                'constraints' => [new Regex('/^(?:[01]\d|2[0-3]):[0-5]\d$/')],
            ]))
            ->add('appearanceLayout', ChoiceType::class, self::field('Layout do painel', 'appearance.layout', [
                'choices' => ['Layout A' => 'A', 'Layout B' => 'B'],
            ]))
            ->add('appearanceBackgroundColor', ColorType::class, self::field('Fundo da tela', 'appearance.background.color'))
            ->add('appearanceMargin', NumberType::class, self::field('Margem da tela (%)', 'appearance.background.margin', [
                'scale' => 1,
                'constraints' => [new Range(min: 0, max: 5)],
            ]))
            ->add('reviewCardBorderColor', ColorType::class, self::field('Borda dos cartões', 'appearance.review.cardBorderColor'))
            ->add('reviewCardRadius', IntegerType::class, self::field('Arredondamento dos cartões (px)', 'appearance.review.cardRadius', [
                'constraints' => [new Range(min: 0, max: 48)],
            ]))
            ->add('reviewCardGap', NumberType::class, self::field('Espaço entre cartões (%)', 'appearance.review.cardGap', [
                'scale' => 1,
                'constraints' => [new Range(min: 0, max: 5)],
            ]))
            ->add('reviewFontFamily', ChoiceType::class, self::field('Fonte geral', 'appearance.review.fontFamily', [
                'choices' => self::fontChoices(),
            ]))

            ->add('featuredBackgroundMode', ChoiceType::class, self::field('Fundo da chamada', 'appearance.cards.featured.backgroundMode', [
                'choices' => ['Cor da prioridade' => 'priority', 'Cor personalizada' => 'custom'],
            ]))
            ->add('featuredCustomBackground', ColorType::class, self::field('Fundo personalizado da chamada', 'appearance.cards.featured.customBackground'))
            ->add('featuredFontColor', ColorType::class, self::field('Texto da chamada', 'appearance.cards.featured.fontColor'))
            ->add('featuredFontFamily', ChoiceType::class, self::field('Fonte da chamada', 'appearance.cards.featured.fontFamily', [
                'choices' => self::fontChoices(),
            ]))
            ->add('featuredLabel', TextType::class, self::field('Título da chamada', 'appearance.cards.featured.label', [
                'constraints' => [new Length(max: 80)],
            ]))
            ->add('featuredLabelSize', NumberType::class, self::field('Tamanho do título (vw)', 'appearance.cards.featured.labelSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 0.5, max: 5)],
            ]))
            ->add('featuredDeskSize', NumberType::class, self::field('Tamanho do local (vw)', 'appearance.cards.featured.deskSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 1, max: 12)],
            ]))
            ->add('featuredTicketSize', NumberType::class, self::field('Tamanho da senha (vw)', 'appearance.cards.featured.ticketSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 2, max: 20)],
            ]))
            ->add('featuredCustomerSize', NumberType::class, self::field('Tamanho do nome (vw)', 'appearance.cards.featured.customerSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 1, max: 10)],
            ]))
            ->add('featuredPrioritySize', NumberType::class, self::field('Tamanho da prioridade (vw)', 'appearance.cards.featured.prioritySize', [
                'scale' => 1,
                'constraints' => [new Range(min: 0.5, max: 4)],
            ]))
            ->add('featuredShowCustomer', CheckboxType::class, self::field('Exibir nome do cliente na chamada', 'appearance.cards.featured.showCustomer', [
                'required' => false,
            ]))
            ->add('featuredShowPriority', CheckboxType::class, self::field('Exibir prioridade na chamada', 'appearance.cards.featured.showPriority', [
                'required' => false,
            ]))
            ->add('featuredAnimationEnabled', CheckboxType::class, self::field('Animar a chamada', 'appearance.cards.featured.animationEnabled', [
                'required' => false,
            ]))
            ->add('featuredCustomerFormat', ChoiceType::class, self::field('Formato do nome na chamada', 'appearance.cards.featured.customerFormat', [
                'choices' => ['Nome e sobrenome' => 'first-last', 'Nome' => 'first', 'Nome completo' => 'full', 'Ocultar' => 'hidden'],
            ]))
            ->add('featuredAnimationPulseMs', IntegerType::class, self::field('Duração da animação (ms)', 'appearance.cards.featured.animationPulseMs', [
                'constraints' => [new Range(min: 200, max: 3000)],
            ]))

            ->add('historyEnabled', CheckboxType::class, self::field('Exibir histórico', 'appearance.cards.history.enabled', [
                'required' => false,
            ]))
            ->add('historyFontColor', ColorType::class, self::field('Texto do histórico', 'appearance.cards.history.fontColor'))
            ->add('historyFontFamily', ChoiceType::class, self::field('Fonte do histórico', 'appearance.cards.history.fontFamily', [
                'choices' => self::fontChoices(),
            ]))
            ->add('historyLabel', TextType::class, self::field('Título do histórico', 'appearance.cards.history.label', [
                'constraints' => [new Length(max: 80)],
            ]))
            ->add('historyLabelSize', NumberType::class, self::field('Tamanho do título do histórico (vw)', 'appearance.cards.history.labelSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 0.5, max: 5)],
            ]))
            ->add('historySize', IntegerType::class, self::field('Quantidade de chamadas no histórico', 'appearance.cards.history.size', [
                'constraints' => [new Range(min: 1, max: 10)],
            ]))
            ->add('historyGap', NumberType::class, self::field('Espaço entre chamadas (%)', 'appearance.cards.history.gap', [
                'scale' => 1,
                'constraints' => [new Range(min: 0, max: 5)],
            ]))
            ->add('historyCallsBackgroundMode', ChoiceType::class, self::field('Fundo das chamadas anteriores', 'appearance.cards.history.calls.backgroundMode', [
                'choices' => ['Cor da prioridade' => 'priority', 'Cor personalizada' => 'custom'],
            ]))
            ->add('historyCallsCustomBackground', ColorType::class, self::field('Fundo personalizado das chamadas anteriores', 'appearance.cards.history.calls.customBackground'))
            ->add('historyCallsFontColor', ColorType::class, self::field('Texto das chamadas anteriores', 'appearance.cards.history.calls.fontColor'))
            ->add('historyCallsFontFamily', ChoiceType::class, self::field('Fonte das chamadas anteriores', 'appearance.cards.history.calls.fontFamily', [
                'choices' => self::fontChoices(),
            ]))
            ->add('historyTicketSize', NumberType::class, self::field('Tamanho da senha no histórico (vw)', 'appearance.cards.history.calls.ticketSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 0.5, max: 8)],
            ]))
            ->add('historyDeskSize', NumberType::class, self::field('Tamanho do local no histórico (vw)', 'appearance.cards.history.calls.deskSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 0.5, max: 5)],
            ]))
            ->add('historyCustomerSize', NumberType::class, self::field('Tamanho do nome no histórico (vw)', 'appearance.cards.history.calls.customerSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 0.5, max: 5)],
            ]))
            ->add('historyShowCustomer', CheckboxType::class, self::field('Exibir nome do cliente no histórico', 'appearance.cards.history.calls.showCustomer', [
                'required' => false,
            ]))
            ->add('historyCustomerFormat', ChoiceType::class, self::field('Formato do nome no histórico', 'appearance.cards.history.calls.customerFormat', [
                'choices' => ['Nome e sobrenome' => 'first-last', 'Nome' => 'first', 'Nome completo' => 'full', 'Ocultar' => 'hidden'],
            ]))

            ->add('footerEnabled', CheckboxType::class, self::field('Exibir rodapé', 'appearance.cards.footer.enabled', [
                'required' => false,
            ]))
            ->add('footerLogoSize', NumberType::class, self::field('Largura da logo (%)', 'appearance.cards.footer.logoSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 5, max: 100)],
            ]))

            ->add('clockEnabled', CheckboxType::class, self::field('Exibir relógio', 'appearance.cards.clock.enabled', [
                'required' => false,
            ]))
            ->add('clockFontColor', ColorType::class, self::field('Texto do relógio', 'appearance.cards.clock.fontColor'))
            ->add('clockFontFamily', ChoiceType::class, self::field('Fonte do relógio', 'appearance.cards.clock.fontFamily', [
                'choices' => self::fontChoices(),
            ]))
            ->add('clockLabel', TextType::class, self::field('Título do relógio', 'appearance.cards.clock.label', [
                'constraints' => [new Length(max: 80)],
            ]))
            ->add('clockLabelSize', NumberType::class, self::field('Tamanho do título do relógio (vw)', 'appearance.cards.clock.labelSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 0.5, max: 4)],
            ]))
            ->add('clockTimeSize', NumberType::class, self::field('Tamanho da hora (vw)', 'appearance.cards.clock.timeSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 1, max: 10)],
            ]))
            ->add('clockDateSize', NumberType::class, self::field('Tamanho da data (vw)', 'appearance.cards.clock.dateSize', [
                'scale' => 1,
                'constraints' => [new Range(min: 0.5, max: 4)],
            ]))
            ->add('clockShowDate', CheckboxType::class, self::field('Exibir data', 'appearance.cards.clock.showDate', [
                'required' => false,
            ]))

            ->add('alertEnabled', CheckboxType::class, self::field('Reproduzir alerta sonoro', 'alertEnabled', [
                'required' => false,
            ]))
            ->add('alertType', ChoiceType::class, self::field('Som do alerta', 'alertType', [
                'choices' => [
                    'Padrão' => 'default',
                    'Bipe' => 'infobleep',
                    'Campainha' => 'alert-bell',
                    'Toque duplo' => 'ding-dong',
                    'Toque longo' => 'doorbell-bingbong',
                    'Sequência' => 'airport-bingbong',
                    'Tom alternado' => 'quito-mariscal-sucre',
                ],
            ]))
            ->add('alertVolume', IntegerType::class, self::field('Volume do alerta (%)', 'alertVolume', [
                'constraints' => [new Range(min: 0, max: 100)],
            ]))
            ->add('alertReinforcement', ChoiceType::class, self::field('Repetição do alerta', 'alertReinforcement', [
                'choices' => ['Uma vez' => 'normal', 'Duas vezes' => 'strong'],
            ]))

            ->add('voiceEnabled', CheckboxType::class, self::field('Vocalizar chamadas', 'voice.enabled', [
                'required' => false,
            ]))
            ->add('voiceLanguage', TextType::class, self::field('Idioma da vocalização', 'voice.language', [
                'attr' => ['data-voice-field' => 'language', 'placeholder' => 'pt-BR'],
                'constraints' => [new Length(max: 20)],
            ]))
            ->add('voiceName', TextType::class, self::field('Voz do navegador', 'voice.name', [
                'required' => false,
                'attr' => ['class' => 'd-none', 'data-voice-field' => 'name', 'data-voice-name-storage' => 'true'],
            ]))
            ->add('voicePolicy', ChoiceType::class, self::field('Preferência de voz', 'voice.policy', [
                'choices' => ['Automática' => 'auto', 'Preferir voz local' => 'prefer_local', 'Somente voz local' => 'local_only'],
            ]))
            ->add('voiceRate', NumberType::class, self::field('Velocidade da voz', 'voice.rate', [
                'scale' => 2,
                'attr' => ['data-voice-field' => 'rate', 'min' => 0.5, 'max' => 1.5, 'step' => 0.05],
                'constraints' => [new Range(min: 0.5, max: 1.5)],
            ]))
            ->add('voicePitch', NumberType::class, self::field('Tom da voz', 'voice.pitch', [
                'scale' => 2,
                'attr' => ['data-voice-field' => 'pitch', 'min' => 0.5, 'max' => 1.5, 'step' => 0.05],
                'constraints' => [new Range(min: 0.5, max: 1.5)],
            ]))
            ->add('voiceVolume', IntegerType::class, [
                'label' => 'Volume da vocalização (%)',
                'mapped' => false,
                'data' => (int) round(((float) ($config['voice']['volume'] ?? 1)) * 100),
                'constraints' => [new Range(min: 0, max: 100)],
                'translation_domain' => false,
            ])
            ->add('voicePronounceLeadingZeros', CheckboxType::class, self::field('Pronunciar os zeros iniciais', 'voice.pronounceLeadingZeros', [
                'required' => false,
                'attr' => ['data-voice-field' => 'leading-zeros'],
            ]))
            ->add('voiceNameFormat', ChoiceType::class, self::field('Formato do nome do cliente', 'voice.nameFormat', [
                'choices' => ['Nome e sobrenome' => 'first_last', 'Nome' => 'first', 'Nome completo' => 'full', 'Ocultar' => 'hidden'],
                'attr' => ['data-voice-field' => 'name-format'],
            ]))
            ->add('voiceFallbackToTicket', CheckboxType::class, self::field('Usar senha quando a frase estiver vazia', 'voice.fallbackToTicket', [
                'required' => false,
                'attr' => ['data-voice-field' => 'fallback'],
            ]))
            ->add('voiceCustomText', TextType::class, self::field('Texto personalizado', 'voice.customText', [
                'required' => false,
                'attr' => ['data-voice-field' => 'custom-text'],
                'constraints' => [new Length(max: 180)],
            ]))
            ->add('voiceComponents', HiddenType::class, self::field('Elementos da frase', 'voice.components'));

        $builder->get('voiceComponents')->addModelTransformer(new CallbackTransformer(
            static fn (mixed $value): string => json_encode(
                is_array($value) ? $value : PainelSettings::DEFAULT_VOICE_COMPONENTS,
                JSON_THROW_ON_ERROR,
            ),
            static function (mixed $value): array {
                $decoded = json_decode((string) $value, true);
                if (!is_array($decoded)) {
                    return PainelSettings::DEFAULT_VOICE_COMPONENTS;
                }

                return array_values(array_filter(
                    array_slice($decoded, 0, 16),
                    static fn (mixed $component): bool => is_string($component)
                        && in_array($component, PainelSettings::VOICE_COMPONENTS, true),
                ));
            },
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'translation_domain' => false,
        ]);
    }

    /** @param array<string,mixed> $options
     *  @return array<string,mixed>
     */
    private static function field(string $label, string $path, array $options = []): array
    {
        $propertyPath = '[' . str_replace('.', '][', $path) . ']';

        return array_merge([
            'label' => $label,
            'property_path' => $propertyPath,
            'translation_domain' => false,
        ], $options);
    }

    /** @return array<string,string> */
    private static function fontChoices(): array
    {
        return [
            'Arial' => 'Arial, Helvetica, sans-serif',
            'Verdana' => 'Verdana, Geneva, sans-serif',
            'Tahoma' => 'Tahoma, Geneva, sans-serif',
            'Trebuchet MS' => 'Trebuchet MS, Helvetica, sans-serif',
            'Georgia' => 'Georgia, serif',
            'Times New Roman' => 'Times New Roman, serif',
            'Courier New' => 'Courier New, monospace',
        ];
    }
}
