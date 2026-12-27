(function (wp, settings) {
    const Panel = wp.editor.PluginDocumentSettingPanel || wp.editPost.PluginDocumentSettingPanel;
    const h = wp.element.createElement;
    const __ = wp.i18n.__;
    if (!Panel || !settings) return;
    const choices = [
        {value: 'auto', label: __('Follow category and default rules', 'blackfury-relay')},
        {value: 'off', label: __('Do not notify Discord', 'blackfury-relay')},
        ...settings.channels
    ];

    function RelayPanel() {
        const state = wp.data.useSelect(function (select) {
            const editor = select('core/editor');
            return {
                meta: editor.getEditedPostAttribute('meta') || {},
                title: editor.getEditedPostAttribute('title'),
                excerpt: editor.getEditedPostAttribute('excerpt')
            };
        }, []);
        const {editPost} = wp.data.useDispatch('core/editor');
        const value = state.meta[settings.meta] || 'auto';
        const selected = choices.find(function (channel) { return channel.value === value; });
        const route = value === 'auto' ? settings.route : selected || {};
        const options = selected ? choices : [...choices, {value, label: __('Unavailable channel', 'blackfury-relay')}];
        const card = settings.card.embed;
        return h(Panel, {name: 'blackfury-relay', title: 'BlackFury Relay'},
            ...(settings.platforms || []).map(function (destination) {
                const excluded = state.meta[settings.excludedMeta] || [];
                const preview = destination.preview || {};
                return h('div', {key: destination.id}, h(wp.components.CheckboxControl, {
                    key: destination.id,
                    label: destination.label,
                    checked: !excluded.includes(destination.id),
                    onChange: function (enabled) {
                        const next = excluded.filter(function (id) { return id !== destination.id; });
                        if (!enabled) next.push(destination.id);
                        editPost({meta: {[settings.excludedMeta]: next}});
                    }
                }), h('details', null,
                    h('summary', null, __('Preview saved introduction', 'blackfury-relay')),
                    h('strong', null, preview.title), h('p', null, preview.introduction),
                    preview.image && h('a', {href: preview.url, target: '_blank', rel: 'noopener noreferrer'}, h('img', {src: preview.image, alt: '', style: {maxWidth: '100%', height: 'auto'}}))
                ));
            }),
            h(wp.components.SelectControl, {
                label: __('Discord destination', 'blackfury-relay'),
                value,
                options,
                onChange: function (next) { editPost({meta: {[settings.meta]: next}}); }
            }),
            value !== 'off' && h('div', {className: 'bfr-preview'},
                h('span', {className: 'bfr-eyebrow'}, route.label || __('Unavailable channel', 'blackfury-relay')),
                h('p', null, settings.card.content),
                card && h('div', {className: 'bfr-embed', style: {'--bfr-accent': route.color || '#5865f2'}},
                    h('strong', null, typeof state.title === 'string' ? state.title || card.title : card.title),
                    h('p', null, typeof state.excerpt === 'string' ? state.excerpt || card.description : card.description),
                    card.image && h('img', {src: card.image, alt: ''})
                )
            ),
            h('p', {className: 'description'}, __('Save your draft and reload to refresh the message, image and category routing.', 'blackfury-relay'))
        );
    }
    wp.plugins.registerPlugin('blackfury-relay', {render: RelayPanel});
})(window.wp, window.blackfuryRelayEditor);
