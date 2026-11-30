(() => {
	'use strict';

	const { blocks, labels } = window.BaiGlassBlocks;
	const { registerBlockType } = wp.blocks;
	const { InnerBlocks, RichText, useBlockProps } = wp.blockEditor;
	const { Button, SelectControl, TextControl, ToggleControl } = wp.components;
	const h = wp.element.createElement;

	function blockShell(name, children, variant = '') {
		return h('div', useBlockProps({ className: ('bai-editor-block ' + variant).trim() }), [
			h('strong', { className: 'bai-editor-heading', key: 'heading' }, blocks[name].title),
			...children,
		]);
	}

	function editMessage(name, { attributes, setAttributes }) {
		const isFold = name === 'fold';
		const type = attributes.type || 'warning';
		return blockShell(name, [
			!isFold && h(SelectControl, {
				key: 'noticeType', label: labels.noticeType, value: type,
				options: Object.entries(labels.noticeTypes).map(([value, label]) => ({ value, label })),
				onChange: type => setAttributes({ type }),
			}),
			h(TextControl, {
				key: 'title', label: labels.title, value: attributes.title,
				placeholder: isFold ? labels.foldTitle : labels.noticeTypes[type],
				onChange: title => setAttributes({ title }),
			}),
			isFold && h(ToggleControl, {
				key: 'open', label: labels.open, checked: attributes.open,
				onChange: open => setAttributes({ open }),
			}),
			h(InnerBlocks, { key: 'content' }),
		], isFold ? '' : 'bai-editor-notice notice-level-' + type);
	}

	function editTable({ attributes, setAttributes }) {
		const { rows, header, hover } = attributes;
		const width = rows[0]?.length || 1;
		const actions = [
			[labels.addRow, () => [...rows, Array(width).fill('')]],
			[labels.addColumn, () => rows.map(row => [...row, ''])],
			[labels.removeRow, () => rows.slice(0, -1), rows.length <= 1],
			[labels.removeColumn, () => rows.map(row => row.slice(0, -1)), width <= 1],
		];
		function renderRow(row, rowIndex, head) {
			return h('tr', { key: rowIndex }, row.map((value, columnIndex) =>
				h(head ? 'th' : 'td', { key: columnIndex, scope: head ? 'col' : undefined },
					h(RichText, {
						tagName: 'div', value, multiline: false, allowedFormats: ['core/bold', 'core/italic', 'core/link', 'core/code'],
						'aria-label': labels.cell.replace('%1$d', rowIndex + 1).replace('%2$d', columnIndex + 1),
						onChange: nextValue => setAttributes({
							rows: rows.map((oldRow, i) => i === rowIndex
								? oldRow.map((cell, j) => j === columnIndex ? nextValue : cell)
								: oldRow),
						}),
					})
				)
			));
		}
		return blockShell('table', [
			h(ToggleControl, { key: 'head', label: labels.header, checked: header, onChange: next => setAttributes({ header: next }) }),
			h(ToggleControl, { key: 'hover', label: labels.hover, checked: hover, onChange: next => setAttributes({ hover: next }) }),
			h('div', { className: 'bai-editor-scroll', key: 'table' },
				h('table', null,
					header && rows.length > 0 && h('thead', null, renderRow(rows[0], 0, true)),
					h('tbody', null, rows.slice(header ? 1 : 0).map((row, i) => renderRow(row, i + (header ? 1 : 0), false)))
				)
			),
			h('div', { className: 'bai-editor-actions', key: 'buttons' }, actions.map(([label, update, disabled]) =>
				h(Button, { key: label, variant: 'secondary', disabled, onClick: () => setAttributes({ rows: update() }) }, label)
			)),
		]);
	}

	function editProgress({ attributes, setAttributes }) {
		return blockShell('progress', [
			h(TextControl, {
				key: 'value', label: labels.percent, type: 'number', min: 0, max: 100, step: 'any',
				value: attributes.value,
				onChange: value => setAttributes({ value: Math.min(100, Math.max(0, Number(value) || 0)) }),
			}),
			h('progress', { key: 'preview', 'aria-label': labels.percent, max: 100, value: attributes.value }),
			h('span', { key: 'text' }, ' ' + attributes.value + '%'),
		]);
	}

	function editCard(name, { attributes, setAttributes }) {
		const fields = name === 'github'
			? [['author', labels.owner], ['project', labels.repository], ['gateway', labels.gateway, 'url']]
			: [['url', labels.url, 'url']];
		return blockShell(name, fields.map(([key, label, type]) => h(TextControl, {
			key, label, type: type || 'text', value: attributes[key],
			onChange: value => setAttributes({ [key]: value }),
		})));
	}

	const editors = {
		table: editTable,
		fold: props => editMessage('fold', props),
		warning: props => editMessage('warning', props),
		progress: editProgress,
		github: props => editCard('github', props),
		post: props => editCard('post', props),
		map: ({ attributes, setAttributes }) => blockShell('map', [
			h(TextControl, {
				key: 'region', label: labels.mapRegion, help: labels.mapRegionHelp, value: attributes.region,
				onChange: region => setAttributes({ region }),
			}),
		]),
		ad: () => blockShell('ad', [h('p', { key: 'help' }, labels.adHelp)]),
	};

	for (const [name, definition] of Object.entries(blocks)) {
		registerBlockType('baiglass/' + name, {
			...definition,
			apiVersion: 3,
			edit: editors[name],
			save: name === 'fold' || name === 'warning' ? () => h(InnerBlocks.Content) : () => null,
		});
	}
})();
