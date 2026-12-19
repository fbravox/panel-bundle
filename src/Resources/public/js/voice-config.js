(function () {
    'use strict';

    const get = (id) => document.getElementById(id);
    const field = (name) => document.querySelector('[data-voice-field="' + name + '"]');
    const labels = {
        priority: 'Prioridade',
        ticket_label: 'Palavra “Senha”',
        ticket_full: 'Sigla e número da senha',
        ticket_prefix: 'Sigla da senha',
        ticket_number: 'Número da senha',
        client_label: 'Palavra “Cliente”',
        customer_name: 'Nome do cliente',
        customer_or_ticket: 'Nome do cliente ou senha',
        local_full: 'Nome e número do local',
        local_name: 'Nome do local',
        local_number: 'Número do local',
        service_name: 'Nome do serviço',
        custom_text: 'Texto personalizado',
    };
    const defaultComponents = ['priority', 'ticket_label', 'ticket_full', 'local_full'];
    const componentInput = field('components');
    const componentsBox = get('painel-voice-components');
    const previewBox = get('painel-voice-preview');
    const voiceNameSelect = get('painel-voice-name-select');
    const voiceNameStorage = document.querySelector('[data-voice-name-storage]');
    let voiceOptionsSignature = null;
    let voiceOptionsPoll = null;
    let components = readComponents();

    function readComponents() {
        try {
            const value = JSON.parse(componentInput?.value || '[]');
            return Array.isArray(value) && value.length
                ? value.filter((key) => labels[key])
                : [...defaultComponents];
        } catch (_) {
            return [...defaultComponents];
        }
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>'"]/g, (character) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
        }[character]));
    }

    function renderComponents() {
        if (!componentsBox) return;
        componentsBox.innerHTML = '';
        components.forEach((key, index) => {
            const row = document.createElement('div');
            row.className = 'd-flex align-items-center justify-content-between gap-2 border-bottom py-2';
            row.innerHTML = '<strong>' + escapeHtml(labels[key] || key) + '</strong>'
                + '<span class="painel-voice-component-actions">'
                + '<button type="button" class="btn btn-outline-secondary painel-voice-order-button" aria-label="Mover para cima" title="Mover para cima" ' + (index === 0 ? 'disabled' : '') + '>↑</button>'
                + '<button type="button" class="btn btn-outline-secondary painel-voice-order-button" aria-label="Mover para baixo" title="Mover para baixo" ' + (index === components.length - 1 ? 'disabled' : '') + '>↓</button>'
                + '<button type="button" class="btn btn-outline-danger painel-voice-remove-button">Remover</button></span>';
            const buttons = row.querySelectorAll('button');
            buttons[0].addEventListener('click', () => {
                [components[index - 1], components[index]] = [components[index], components[index - 1]];
                renderComponents();
                updatePreview();
            });
            buttons[1].addEventListener('click', () => {
                [components[index + 1], components[index]] = [components[index], components[index + 1]];
                renderComponents();
                updatePreview();
            });
            buttons[2].addEventListener('click', () => {
                components.splice(index, 1);
                renderComponents();
                updatePreview();
            });
            componentsBox.appendChild(row);
        });
        if (!components.length) {
            componentsBox.innerHTML = '<div class="text-muted py-2">Nenhum elemento. A prévia usará a senha como alternativa.</div>';
        }
        if (componentInput) componentInput.value = JSON.stringify(components);
    }

    function spellPrefix(value) {
        const names = {
            A: 'á', B: 'bê', C: 'cê', D: 'dê', E: 'é', F: 'éfe', G: 'gê', H: 'agá',
            I: 'i', J: 'jóta', K: 'cá', L: 'éle', M: 'ême', N: 'êne', O: 'ó', P: 'pê',
            Q: 'quê', R: 'érre', S: 'ésse', T: 'tê', U: 'u', V: 'vê', W: 'dáblio',
            X: 'xis', Y: 'ípsilon', Z: 'zê',
        };
        const normalized = String(value || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toUpperCase()
            .replace(/[^A-Z0-9]/g, '');
        return [...normalized].map((character) => names[character] || character).join(', ');
    }

    function ticketSpeech(value, leading) {
        const raw = String(value || '').trim();
        const prefix = spellPrefix(raw.match(/[A-Za-zÀ-ÖØ-öø-ÿ]+/)?.[0] || '');
        const digits = raw.match(/\d+/)?.[0] || '';
        const number = leading ? digits.split('').join(', ') : String(Number(digits || 0));
        return { prefix, number, full: [prefix, number].filter(Boolean).join(', ') };
    }

    function formatName(value, format) {
        const name = String(value || '').trim();
        if (!name || format === 'hidden') return '';
        if (format === 'full') return name;
        const parts = name.split(/\s+/).filter(Boolean);
        return format === 'first' || parts.length < 2
            ? parts[0] || ''
            : parts[0] + ' ' + parts[parts.length - 1];
    }

    function currentSettings() {
        const value = (name, fallback) => field(name)?.value ?? fallback;
        const checked = (name, fallback) => field(name)?.checked ?? fallback;
        return {
            language: value('language', 'pt-BR'),
            name: value('name', ''),
            policy: value('policy', 'auto'),
            rate: Number(value('rate', .86)) || .86,
            pitch: Number(value('pitch', 1)) || 1,
            volume: Math.max(0, Math.min(100, Number(value('volume', 100)) || 0)),
            leadingZeros: checked('leading-zeros', true),
            nameFormat: value('name-format', 'first_last'),
            fallback: checked('fallback', true),
            customText: value('custom-text', '').trim(),
        };
    }

    function buildPreview() {
        const settings = currentSettings();
        const ticketData = ticketSpeech(get('painel-voice-sample-ticket')?.value, settings.leadingZeros);
        const ticket = ticketData.full;
        const customer = formatName(get('painel-voice-sample-name')?.value, settings.nameFormat);
        const local = get('painel-voice-sample-local')?.value.trim() || '';
        const localParts = local.match(/^(.*?)(\d+)$/);
        const service = get('painel-voice-sample-service')?.value.trim() || '';
        const priority = get('painel-voice-sample-priority')?.checked;
        const values = {
            priority: priority ? 'Prioridade' : '',
            ticket_label: 'Senha',
            ticket_full: ticket,
            ticket_prefix: ticketData.prefix,
            ticket_number: ticketData.number,
            client_label: 'Cliente',
            customer_name: customer,
            customer_or_ticket: customer || 'Senha ' + ticket,
            local_full: local,
            local_name: localParts?.[1]?.trim() || local,
            local_number: localParts?.[2] || '',
            service_name: service,
            custom_text: settings.customText,
        };
        const parts = components.map((key) => values[key] || '').filter(Boolean);
        if (!parts.length && settings.fallback) parts.push('Senha', ticket);
        return parts.length ? parts.join('. ') + '.' : '';
    }

    function updatePreview() {
        if (previewBox) previewBox.textContent = buildPreview();
    }

    function sameLanguage(voice, language) {
        const voiceLanguage = String(voice?.lang || '').toLowerCase();
        const target = String(language || 'pt-BR').toLowerCase();
        return voiceLanguage === target
            || voiceLanguage.split(/[-_]/)[0] === target.split(/[-_]/)[0];
    }

    function languageLabel(language) {
        const normalized = String(language || 'pt-BR').replace('_', '-').toLowerCase();
        const known = {
            'pt-br': 'Português do Brasil',
            'pt-pt': 'Português de Portugal',
            'en-us': 'Inglês dos Estados Unidos',
            'en-gb': 'Inglês do Reino Unido',
            'es-es': 'Espanhol da Espanha',
        };
        if (known[normalized]) return known[normalized];
        try {
            return new Intl.DisplayNames(['pt-BR'], { type: 'language' }).of(language) || language;
        } catch (_) {
            return language;
        }
    }

    function voiceLabel(voice) {
        const name = String(voice?.name || voice?.voiceURI || '').trim();
        const language = String(voice?.lang || '').trim();
        const availability = voice?.localService === true ? 'Local/offline' : 'Remota/online';
        return [name, language, availability].filter(Boolean).join(' — ');
    }

    function availableVoices() {
        if (!('speechSynthesis' in window)) return [];
        return (window.speechSynthesis.getVoices() || [])
            .filter((voice) => voice && (voice.name || voice.voiceURI))
            .sort((left, right) => voiceLabel(left).localeCompare(voiceLabel(right), 'pt-BR'));
    }

    function populateVoiceOptions() {
        if (!voiceNameSelect) return;

        const currentName = String(voiceNameStorage?.value || voiceNameSelect.value || '').trim();
        const language = String(field('language')?.value || 'pt-BR').trim() || 'pt-BR';
        const voices = availableVoices();
        const signature = language + '|' + voices.map((voice) => [
            voice.name,
            voice.voiceURI,
            voice.lang,
            voice.localService ? 'local' : 'remote',
        ].join('|')).join('||');
        if (signature === voiceOptionsSignature) return voices.length > 0;
        voiceOptionsSignature = signature;
        const languageVoices = voices.filter((voice) => sameLanguage(voice, language));
        const candidates = languageVoices.length ? languageVoices : voices;
        const options = [{
            value: '',
            label: 'Automática — ' + languageLabel(language),
        }];
        const values = new Set(['']);

        candidates.forEach((voice) => {
            const value = String(voice.name || voice.voiceURI || '').trim();
            if (!value || values.has(value)) return;
            values.add(value);
            options.push({ value, label: voiceLabel(voice) });
        });

        if (currentName && !values.has(currentName)) {
            values.add(currentName);
            options.push({
                value: currentName,
                label: currentName + ' — configurada, mas não disponível neste navegador',
            });
        }

        voiceNameSelect.innerHTML = '';
        options.forEach((option) => {
            const element = document.createElement('option');
            element.value = option.value;
            element.textContent = option.label;
            voiceNameSelect.appendChild(element);
        });
        voiceNameSelect.value = currentName && values.has(currentName) ? currentName : '';
        if (voiceNameStorage) voiceNameStorage.value = voiceNameSelect.value;
        return candidates.length > 0;
    }

    function refreshVoiceOptions() {
        const loaded = populateVoiceOptions();
        if (loaded && voiceOptionsPoll !== null) {
            window.clearInterval(voiceOptionsPoll);
            voiceOptionsPoll = null;
        }
    }

    function startVoiceOptionsLoading() {
        refreshVoiceOptions();
        if (!('speechSynthesis' in window) || voiceOptionsPoll !== null || availableVoices().length) return;

        let attempts = 0;
        voiceOptionsPoll = window.setInterval(() => {
            attempts += 1;
            refreshVoiceOptions();
            if (attempts >= 40 && voiceOptionsPoll !== null) {
                window.clearInterval(voiceOptionsPoll);
                voiceOptionsPoll = null;
            }
        }, 250);
    }

    function chooseVoice(settings) {
        if (!('speechSynthesis' in window)) return null;
        const voices = window.speechSynthesis.getVoices() || [];
        const configured = voices.find((voice) => voice.name === String(settings.name || '').trim()) || null;
        const languageVoices = voices.filter((voice) => sameLanguage(voice, settings.language));
        const localVoices = languageVoices.filter((voice) => voice.localService === true);
        if (settings.policy === 'local_only') return localVoices[0] || null;
        if (settings.policy === 'prefer_local') return configured || localVoices[0] || languageVoices[0] || null;
        return configured || languageVoices[0] || null;
    }

    function waitForVoices(timeout) {
        if (!('speechSynthesis' in window) || window.speechSynthesis.getVoices().length) return Promise.resolve();
        return new Promise((resolve) => {
            let finished = false;
            const finish = () => {
                if (finished) return;
                finished = true;
                window.speechSynthesis.removeEventListener?.('voiceschanged', finish);
                resolve();
            };
            window.speechSynthesis.addEventListener?.('voiceschanged', finish, { once: true });
            window.setTimeout(finish, timeout || 800);
            window.speechSynthesis.getVoices();
        });
    }

    async function playPreview() {
        if (!('speechSynthesis' in window)) {
            window.alert('Este navegador não oferece Web Speech API.');
            return;
        }
        const settings = currentSettings();
        const phrase = buildPreview();
        await waitForVoices();
        const voice = chooseVoice(settings);
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(phrase);
        utterance.lang = settings.language;
        utterance.rate = Math.max(.5, Math.min(1.5, settings.rate));
        utterance.pitch = Math.max(.5, Math.min(1.5, settings.pitch));
        utterance.volume = settings.volume / 100;
        if (voice) utterance.voice = voice;
        window.speechSynthesis.speak(utterance);
    }

    get('painel-add-voice-component')?.addEventListener('click', () => {
        const value = get('painel-voice-component-type')?.value;
        if (labels[value]) {
            components.push(value);
            renderComponents();
            updatePreview();
        }
    });
    get('painel-update-voice-preview')?.addEventListener('click', updatePreview);
    get('painel-play-voice-preview')?.addEventListener('click', playPreview);
    voiceNameSelect?.addEventListener('change', () => {
        if (voiceNameStorage) voiceNameStorage.value = voiceNameSelect.value;
        updatePreview();
    });
    document.querySelectorAll('[data-voice-field]').forEach((element) => {
        element.addEventListener('input', updatePreview);
        element.addEventListener('change', updatePreview);
    });
    field('language')?.addEventListener('change', refreshVoiceOptions);
    field('language')?.addEventListener('input', refreshVoiceOptions);
    if ('speechSynthesis' in window) {
        window.speechSynthesis.addEventListener?.('voiceschanged', refreshVoiceOptions);
    }
    ['painel-voice-sample-ticket', 'painel-voice-sample-name', 'painel-voice-sample-local', 'painel-voice-sample-service']
        .forEach((id) => get(id)?.addEventListener('input', updatePreview));
    get('painel-voice-sample-priority')?.addEventListener('change', updatePreview);

    renderComponents();
    startVoiceOptionsLoading();
    updatePreview();
})();
