// Source-level React SSR checks. These do not substitute for a real browser trial.
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { registerHooks } from 'node:module';
import { fileURLToPath, pathToFileURL } from 'node:url';
import ts from 'typescript';
import React from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const reactUrl = import.meta.resolve('react');
registerHooks({
    resolve(specifier, context, next) {
        if (specifier === '@inertiajs/react')
            return { url: 'engiboard:test-inertia', shortCircuit: true };
        const base = specifier.startsWith('@/')
            ? path.join(root, 'resources/js', specifier.slice(2))
            : specifier.startsWith('.') &&
                context.parentURL?.startsWith('file:')
              ? path.resolve(
                    path.dirname(fileURLToPath(context.parentURL)),
                    specifier,
                )
              : null;
        if (base)
            for (const filename of [
                base,
                base + '.ts',
                base + '.tsx',
                base + '.js',
            ])
                if (fs.existsSync(filename) && fs.statSync(filename).isFile())
                    return {
                        url: pathToFileURL(filename).href,
                        shortCircuit: true,
                    };
        return next(specifier, context);
    },
    load(url, context, next) {
        if (url === 'engiboard:test-inertia')
            return {
                format: 'module',
                source: `import React from ${JSON.stringify(reactUrl)};export const router={on:()=>()=>{},get:()=>{}};export const usePage=()=>({url:'/work',props:{}});export const Link=({href,children,className,...props})=>React.createElement('a',{href,className,'aria-current':props['aria-current']},children);`,
                shortCircuit: true,
            };
        if (
            url.startsWith('file:') &&
            /\.(ts|tsx)$/.test(url) &&
            !url.includes('/node_modules/')
        )
            return {
                format: 'module',
                source: ts.transpileModule(
                    fs.readFileSync(fileURLToPath(url), 'utf8'),
                    {
                        compilerOptions: {
                            module: ts.ModuleKind.ESNext,
                            target: ts.ScriptTarget.ES2022,
                            jsx: ts.JsxEmit.ReactJSX,
                        },
                    },
                ).outputText,
                shortCircuit: true,
            };
        return next(url, context);
    },
});
const base = pathToFileURL(
    root + '/resources/js/components/engineering/workspace/',
).href;
const { FormErrorsContext, FormField } = await import(base + 'form.tsx');
const { StructuredList } =
    await import('../resources/js/components/engineering/core/structured-list.tsx');
let checks = 0;
function check(fn) {
    fn();
    checks++;
}
const structuredHtml = renderToStaticMarkup(
    React.createElement(StructuredList, {
        caption: 'Daftar master',
        rows: [{ id: 1, code: 'ENG', name: 'Engineering' }],
        rowKey: (row) => row.id,
        columns: [
            { key: 'code', label: 'Kode', render: (row) => row.code },
            { key: 'name', label: 'Nama', render: (row) => row.name },
        ],
    }),
);
check(() => assert.match(structuredHtml, /<table/));
check(() =>
    assert.match(structuredHtml, /<caption[^>]*>Daftar master<\/caption>/),
);
check(() => assert.match(structuredHtml, /<th[^>]*>Kode<\/th>/));
check(() => assert.match(structuredHtml, /<ul[^>]*aria-label="Daftar master"/));
check(() => assert.match(structuredHtml, /Engineering/));
check(() =>
    assert.equal(
        renderToStaticMarkup(
            React.createElement(StructuredList, {
                caption: 'Kosong',
                rows: [],
                columns: [],
                rowKey: () => '',
            }),
        ),
        '',
    ),
);
const fieldHtml = renderToStaticMarkup(
    React.createElement(
        FormErrorsContext,
        { value: { email: ['Alamat email tidak valid.'] } },
        React.createElement(
            FormField,
            { label: 'Email' },
            React.createElement('input', { name: 'email' }),
        ),
    ),
);
check(() => assert.match(fieldHtml, /aria-invalid="true"/));
check(() => assert.match(fieldHtml, /aria-describedby=/));
check(() => assert.match(fieldHtml, /Alamat email tidak valid/));
const { Field: CoreField } =
    await import('../resources/js/components/engineering/core/ui.tsx');
const coreFieldHtml = renderToStaticMarkup(
    React.createElement(
        FormErrorsContext,
        { value: { title: ['Judul tidak valid.'] } },
        React.createElement(CoreField, { name: 'title', label: 'Judul' }),
    ),
);
check(() => assert.match(coreFieldHtml, /aria-invalid="true"/));
check(() => assert.match(coreFieldHtml, /Judul tidak valid/));
const { RoleOptions, validateRoleSelection } =
    await import('../resources/js/components/engineering/core/accounts.tsx');
const roleOptionsHtml = renderToStaticMarkup(
    React.createElement(RoleOptions, {
        selected: ['engineering_manager', 'project_leader'],
    }),
);
const roleInputs = Array.from(
    roleOptionsHtml.matchAll(/<input[^>]+>/g),
    (match) => match[0],
);
check(() =>
    assert.match(
        roleInputs.find((input) =>
            input.includes('value="engineering_manager"'),
        ),
        /checked=""/,
    ),
);
check(() =>
    assert.match(
        roleInputs.find((input) => input.includes('value="project_leader"')),
        /checked=""/,
    ),
);
check(() =>
    assert.doesNotMatch(
        roleInputs.find((input) => input.includes('value="client"')),
        /checked=""/,
    ),
);
check(() =>
    assert.throws(() => validateRoleSelection([]), /setidaknya satu peran/),
);
check(() =>
    assert.throws(
        () => validateRoleSelection(['client', 'project_leader']),
        /tidak dapat digabung/,
    ),
);
check(() => assert.deepEqual(validateRoleSelection(['client']), ['client']));
const { default: AssetCosts } = await import(base + '../asset-costs.tsx');
const assetCostProps = {
    assetId: '1',
    projectId: '42',
    assetVersion: 3,
    files: [],
};
const legacyAssetCostHtml = renderToStaticMarkup(
    React.createElement(AssetCosts, { ...assetCostProps, available: false }),
);
check(() => assert.match(legacyAssetCostHtml, /menunggu penerapan migrasi/));
const assetCostHtml = renderToStaticMarkup(
    React.createElement(AssetCosts, { ...assetCostProps, available: true }),
);
check(() => assert.match(assetCostHtml, /tidak menambah actual/));
const { default: WorkList, WorkResults } =
    await import('../resources/js/components/engineering/core/work-list.tsx');
const workRow = {
    id: '42',
    title: 'Ganti pompa',
    temporary_number: 'OPE-D-42',
    approval_status: 'under_review',
    work_status: 'planning',
    requester_name: 'Penguji',
    organization: {
        plant_code: 'SJA-I',
        division_code: 'OPS',
        department_name: 'Engineering',
    },
    created_at: '2026-12-17',
    location: 'Ruang pompa',
    required_date: '2026-12-21',
};
const mobileAndDesktop = renderToStaticMarkup(
    React.createElement(WorkResults, {
        kind: 'ope',
        rows: [workRow],
        filtered: false,
    }),
);
check(() => assert.match(mobileAndDesktop, /<ul[^>]*xl:hidden/));
check(() => assert.match(mobileAndDesktop, /<table/));
check(() =>
    assert.equal(
        (mobileAndDesktop.match(/href="\/work\/ope\/42"/g) ?? []).length,
        2,
    ),
);
check(() => assert.match(mobileAndDesktop, /OPE-D-42/));
check(() => assert.match(mobileAndDesktop, /Dalam pemeriksaan/));
const filteredEmpty = renderToStaticMarkup(
    React.createElement(WorkResults, {
        kind: 'project',
        rows: [],
        filtered: true,
    }),
);
check(() => assert.match(filteredEmpty, /Tidak ada pekerjaan yang cocok/));
const restrictedList = renderToStaticMarkup(
    React.createElement(WorkList, { kind: 'ope', canCreate: false }),
);
check(() => assert.doesNotMatch(restrictedList, /Buat draf/));
check(() => assert.match(restrictedList, /Memuat daftar pekerjaan/));
const editableList = renderToStaticMarkup(
    React.createElement(WorkList, { kind: 'project', canCreate: true }),
);
check(() => assert.match(editableList, /href="\/work\/project\/create"/));
const { default: OpeCreate } =
    await import('../resources/js/components/engineering/core/ope-create.tsx');
const { configurationSections, ConfigurationSubmenu } =
    await import('../resources/js/components/engineering/core/configuration-navigation.tsx');
const settingsUser = {
    roles: ['administrator'],
    permissions: ['settings.manage', 'users.manage'],
};
const limitedSettingsUser = {
    roles: ['engineering_manager'],
    permissions: ['settings.manage'],
};
check(() => assert.equal(configurationSections(settingsUser).length, 11));
check(() => assert.equal(configurationSections().length, 0));
check(() => assert.deepEqual(configurationSections(limitedSettingsUser), []));
check(() =>
    assert.deepEqual(
        configurationSections({
            roles: ['administrator'],
            permissions: ['settings.manage'],
        }).map(({ key }) => key),
        [
            'overview',
            'ope',
            'organization',
            'material-units',
            'currencies',
            'master-transfer',
            'numbering',
            'project-summary',
            'attachments',
            'integration',
        ],
    ),
);
const { formatMoney, formatQuantity, quantityInputValue } =
    await import('../resources/js/components/engineering/core/currency-format.tsx');
check(() => assert.equal(formatQuantity('1234.0000'), '1.234'));
check(() => assert.equal(formatQuantity('1234.1250'), '1.234,125'));
check(() =>
    assert.equal(formatQuantity('999.9999', { decimal_places: 2 }), '1.000,00'),
);
check(() =>
    assert.equal(
        formatQuantity('1234.5000', {
            decimal_places: 2,
            decimal_separator: 'dot',
            group_separator: 'comma',
        }),
        '1,234.50',
    ),
);
check(() => assert.equal(formatQuantity('0.0001'), '0,0001'));
check(() => assert.equal(formatQuantity(null), '—'));
check(() => assert.equal(quantityInputValue('1234.5000'), '1234.5'));
check(() => assert.equal(quantityInputValue('0.0001'), '0.0001'));
check(() =>
    assert.equal(
        formatMoney('9007199254740993123.50', 'IDR', { IDR: 'Rp' }),
        'Rp 9.007.199.254.740.993.123,50',
    ),
);
check(() =>
    assert.equal(formatMoney('12', 'USD', { USD: 'US$' }), 'US$ 12,00'),
);
check(() =>
    assert.equal(formatMoney('-1000.25', 'EUR', { EUR: '€' }), '-€ 1.000,25'),
);
check(() =>
    assert.equal(
        formatMoney(null, 'IDR', {}, 'Belum tersedia'),
        'Belum tersedia',
    ),
);
check(() =>
    assert.equal(
        formatMoney('9007199254740993123.995', 'USD', { USD: '$' }, '—', {
            decimal_places: 2,
            decimal_separator: 'dot',
            group_separator: 'comma',
        }),
        '$ 9,007,199,254,740,993,124.00',
    ),
);
check(() =>
    assert.equal(
        formatMoney('-1234.5', 'IDR', { IDR: 'Rp' }, '—', {
            decimal_places: 0,
            group_separator: 'none',
        }),
        '-Rp 1235',
    ),
);
const submenuHtml = renderToStaticMarkup(
    React.createElement(ConfigurationSubmenu, {
        me: settingsUser,
        url: '/work/configuration?section=attachments',
    }),
);
check(() =>
    assert.match(
        submenuHtml,
        /href="\/work\/configuration\?section=attachments"[^>]*aria-current="page"/,
    ),
);
check(() => assert.match(submenuHtml, /Submenu konfigurasi/));
const createOptions = {
    organization: null,
    people: [],
    ope_types_ready: true,
    ope_types: [
        {
            key: 'teknis',
            name: 'Teknis',
            active: true,
            required_categories: ['Gambar'],
        },
    ],
    integration: { enabled: false, state: 'deferred', data_complete: false },
};
const client = {
    id: '3',
    name: 'Client',
    email: 'fixture@example.test',
    roles: ['client'],
    permissions: ['ope.create', 'ope.view_own'],
};
const createHtml = renderToStaticMarkup(
    React.createElement(OpeCreate, { me: client, options: createOptions }),
);
check(() => assert.match(createHtml, /name="ope_type_key" required=""/));
check(() => assert.match(createHtml, /Teknis/));
check(() => assert.match(createHtml, /Draf belum dikirim untuk persetujuan/));
check(() => assert.match(createHtml, /name="background" required=""/));
check(() => assert.match(createHtml, /Pilih berkas/));
const noTypesHtml = renderToStaticMarkup(
    React.createElement(OpeCreate, {
        me: client,
        options: { ...createOptions, ope_types: [] },
    }),
);
check(() => assert.match(noTypesHtml, /Belum ada jenis OPE aktif/));
check(() => assert.doesNotMatch(noTypesHtml, /name="ope_type_key"/));
const noPermissionHtml = renderToStaticMarkup(
    React.createElement(OpeCreate, {
        me: { ...client, permissions: ['ope.view_own'] },
        options: createOptions,
    }),
);
check(() => assert.doesNotMatch(noPermissionHtml, /<form/));
check(() =>
    assert.match(noPermissionHtml, /tidak memiliki akses untuk membuat OPE/),
);
const { uploadAttachments } =
    await import('../resources/js/components/engineering/core/ope-upload.ts');
const { EngineeringApiError } =
    await import('../resources/js/api/engineering.ts');
const selectedFiles = ['a.pdf', 'b.png', 'c.jpg', 'd.pdf'].map(
    (name, index) => ({
        id: String(index),
        file: new File(['test'], name),
        status: 'queued',
        fields: {
            purpose: 'submission',
            reason: 'Bukti',
            ope_category: index === 0 ? 'Gambar' : '',
        },
    }),
);
const uploadCalls = [];
const commits = new Map();
let serverVersion = 3;
let reject = true;
const upload = async (path, method, body, key) => {
    const name = body.get('file').name;
    const version = Number(body.get('version'));
    uploadCalls.push({
        path,
        method,
        name,
        version,
        key,
        category: body.get('ope_category'),
        reason: body.get('reason'),
    });
    if (commits.has(key)) {
        assert.equal(commits.get(key).version, version);
        return { data: { version: commits.get(key).result } };
    }
    if (name === 'c.jpg' && reject)
        throw new EngineeringApiError('Berkas ditolak', 422);
    if (version !== serverVersion)
        throw new EngineeringApiError(
            'Versi data berubah. Muat ulang sebelum menyimpan.',
            409,
        );
    const result = ++serverVersion;
    commits.set(key, { version, result });
    if (name === 'b.png') throw new Error('Respons hilang sesudah commit');
    return { data: { version: result } };
};
const partial = await uploadAttachments(
    'core/ope/42/files',
    3,
    selectedFiles,
    upload,
    async () => serverVersion,
    () => {},
);
check(() => assert.equal(partial.ok, false));
check(() =>
    assert.deepEqual(
        partial.entries.map((entry) => entry.status),
        ['succeeded', 'failed', 'failed', 'succeeded'],
    ),
);
check(() => assert.equal(partial.entries[1].uncertain, true));
check(() => assert.equal(partial.entries[2].uncertain, false));
check(() => assert.equal(partial.entries[2].request, undefined));
check(() => assert.equal(uploadCalls.length, 4));
check(() => assert.equal(uploadCalls[0].category, 'Gambar'));
check(() => assert.equal(uploadCalls[0].reason, 'Bukti'));
check(() => assert.equal(uploadCalls[0].path, 'core/ope/42/files'));
const firstAmbiguous = uploadCalls[1];
reject = false;
const retriedOne = await uploadAttachments(
    'core/ope/42/files',
    partial.version,
    partial.entries,
    upload,
    async () => serverVersion,
    () => {},
    '1',
);
check(() => assert.equal(retriedOne.ok, false));
check(() => assert.equal(retriedOne.entries[1].status, 'succeeded'));
check(() => assert.equal(retriedOne.entries[2].status, 'failed'));
check(() => assert.equal(uploadCalls.length, 5));
const retried = await uploadAttachments(
    'core/ope/42/files',
    retriedOne.version,
    retriedOne.entries,
    upload,
    async () => serverVersion,
    () => {},
    '2',
);
check(() => assert.equal(retried.ok, true));
check(() => assert.equal(retried.version, 7));
check(() => assert.equal(commits.size, 4));
check(() =>
    assert.deepEqual(
        uploadCalls.slice(4).map((call) => call.name),
        ['b.png', 'c.jpg'],
    ),
);
check(() => assert.equal(uploadCalls[4].key, firstAmbiguous.key));
check(() => assert.equal(uploadCalls[4].version, firstAmbiguous.version));
check(() => assert.equal(uploadCalls[5].version, 6));
// A precise stale version response authorizes changing the version, with the same key.
const staleCalls = [];
const stale = await uploadAttachments(
    'core/project/1/files',
    1,
    [selectedFiles[0]],
    async (_path, _method, body, key) => {
        staleCalls.push({ version: Number(body.get('version')), key });
        if (staleCalls.length === 1)
            throw new EngineeringApiError(
                'Versi data berubah. Muat ulang sebelum menyimpan.',
                409,
            );
        return { data: { version: 3 } };
    },
    async () => (staleCalls.length ? 2 : 1),
    () => {},
);
check(() => assert.equal(stale.ok, true));
check(() =>
    assert.deepEqual(
        staleCalls.map((call) => call.version),
        [1, 2],
    ),
);
check(() => assert.equal(staleCalls[0].key, staleCalls[1].key));
const {
    attachmentPolicy,
    attachmentPolicyValues,
    AttachmentPolicyFields,
    reviewerSelection,
    ReviewerOptions,
    loadUsers,
    ReviewerPanel,
} =
    await import('../resources/js/components/engineering/core/configuration.tsx');
const existingPolicy = attachmentPolicy({
    max_files: 7,
    aggregate_mb: 60,
    retention_days: 365,
    types: [
        { mime: 'application/pdf', max_mb: 12 },
        { mime: 'image/png', max_mb: 4 },
    ],
});
check(() =>
    assert.deepEqual(attachmentPolicyValues(existingPolicy), {
        pdf: 12,
        png: 4,
        jpeg: 0,
        max_files: 7,
        aggregate_mb: 60,
        retention_days: 365,
    }),
);
check(() => assert.equal(attachmentPolicy(null), undefined));
check(() => assert.equal(attachmentPolicy({ types: [] }), undefined));
const policyHtml = renderToStaticMarkup(
    React.createElement(AttachmentPolicyFields, { policy: existingPolicy }),
);
check(() => assert.match(policyHtml, /name="pdf"[^>]*value="12"/));
check(() => assert.match(policyHtml, /name="jpeg"[^>]*value="0"/));
check(() => assert.match(policyHtml, /name="max_files"[^>]*value="7"/));
const emptyPolicyHtml = renderToStaticMarkup(
    React.createElement(AttachmentPolicyFields),
);
check(() => assert.match(emptyPolicyHtml, /name="pdf"[^>]*value=""/));
const reviewerUsers = [
    { id: '1', name: 'Aktif', active: true, roles: ['project_leader'] },
    {
        id: '2',
        name: 'Nonaktif',
        active: false,
        roles: ['engineering_administration'],
    },
    { id: '3', name: 'Client', active: true, roles: ['client'] },
];
const reviewSelection = reviewerSelection(reviewerUsers, [2, 9]);
check(() =>
    assert.deepEqual(
        reviewSelection.candidates.map((user) => user.id),
        ['1', '2'],
    ),
);
check(() => assert.deepEqual(reviewSelection.missing, [9]));
const reviewerHtml = renderToStaticMarkup(
    React.createElement(ReviewerOptions, {
        candidates: reviewSelection.candidates,
        missing: reviewSelection.missing,
        selected: [2, 9],
    }),
);
const reviewerInputs = Array.from(
    reviewerHtml.matchAll(/<input[^>]+>/g),
    (match) => match[0],
);
check(() =>
    assert.match(
        reviewerInputs.find((input) => input.includes('value="2"')),
        /checked=""/,
    ),
);
check(() =>
    assert.match(
        reviewerInputs.find((input) => input.includes('value="9"')),
        /checked=""/,
    ),
);
check(() =>
    assert.doesNotMatch(
        reviewerInputs.find((input) => input.includes('value="1"')),
        /checked=""/,
    ),
);
const renderReviewers = (active) =>
    renderToStaticMarkup(
        React.createElement(ReviewerPanel, {
            active,
            reviewersSetting: { key: 'spp_reviewers', value: [9], version: 2 },
            onSaved: () => {},
        }),
    );
check(() => assert.equal(renderReviewers(false), ''));
const loadingReviewers = renderReviewers(true);
check(() =>
    assert.match(loadingReviewers, /role="status".*Memuat akun pemeriksa SPP/s),
);
check(() =>
    assert.doesNotMatch(
        loadingReviewers,
        /tidak ditemukan|Ubah penunjukan|<form/,
    ),
);
await assert.rejects(
    loadUsers(async (page) => {
        if (page === 2) throw new Error('Halaman kedua gagal');
        return {
            data: reviewerUsers,
            meta: { current_page: page, last_page: 2 },
        };
    }),
    /Halaman kedua gagal/,
);
const requestedPages = [];
const allUsers = await loadUsers(async (page) => {
    requestedPages.push(page);
    return {
        data: [{ id: String(page) }],
        meta: { current_page: page, last_page: 3 },
    };
});
check(() => assert.deepEqual(requestedPages, [1, 2, 3]));
check(() =>
    assert.deepEqual(
        allUsers.map((user) => user.id),
        ['1', '2', '3'],
    ),
);
console.log(
    `PASS ${checks} workspace React SSR checks (labelled fixture; no browser or live API).`,
);
