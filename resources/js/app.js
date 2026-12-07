const filters = document.querySelector('[data-filters]');

// Rows open to show notes, alternatives and the edit link. Clicking anywhere on a row
// toggles it, except on its links.
document.querySelector('[data-rows]')?.addEventListener('click', (event) => {
    const row = event.target.closest('[data-row]');
    if (!row || event.target.closest('a') || getSelection().toString()) return;

    const open = row.toggleAttribute('data-open');
    row.querySelector('[data-toggle]').setAttribute('aria-expanded', open);
});

if (filters) {
    const tbody = document.querySelector('[data-rows]');
    const rows = [...tbody.querySelectorAll('[data-row]')];
    const visibleCount = document.querySelector('[data-visible-count]');
    const empty = document.querySelector('[data-empty]');
    const topDivider = tbody.querySelector('[data-top-divider]');
    const field = (name) => filters.querySelector(`[data-filter="${name}"]`);
    const sortSelect = filters.querySelector('[data-sort]');
    const languages = [...field('language').options].map((option) => option.value).filter(Boolean);

    const apply = () => {
        const search = field('search').value.trim().toLowerCase();
        const language = field('language').value;
        const status = field('status').value;
        const party = field('party').value;
        const scope = field('scope').value;
        const sort = sortSelect.value;

        const matches = (row) => {
            if (search && !row.dataset.search.includes(search)) return false;
            if (scope === 'top' && row.dataset.top !== '1') return false;
            if (party === 'first' && row.dataset.firstParty !== '1') return false;
            if (party === 'third' && row.dataset.firstParty === '1') return false;
            if (status) {
                const checked = language ? [language] : languages;
                if (!checked.some((key) => row.dataset[`status${key[0].toUpperCase()}${key.slice(1)}`] === status)) return false;
            }
            return true;
        };

        const sorted = [...rows].sort((a, b) =>
            sort === 'name'
                ? a.dataset.name.localeCompare(b.dataset.name)
                : Number(b.dataset[sort]) - Number(a.dataset[sort]),
        );

        // Sorted by downloads, the top packages come first, so the divider marks where they end.
        let rank = 0;
        let topVisible = false;
        let dividerPlaced = false;
        for (const row of sorted) {
            const visible = matches(row);
            row.hidden = !visible;
            if (visible && row.dataset.top === '1') topVisible = true;
            if (visible && row.dataset.top !== '1' && topDivider && !dividerPlaced) {
                tbody.appendChild(topDivider);
                dividerPlaced = true;
            }
            if (visible) row.querySelector('[data-rank]').textContent = ++rank;
            tbody.appendChild(row);
        }
        if (topDivider) topDivider.hidden = !(dividerPlaced && topVisible && sort === 'monthly');

        visibleCount.textContent = rank;
        empty.classList.toggle('hidden', rank > 0);

        const params = new URLSearchParams();
        if (search) params.set('q', search);
        if (language) params.set('language', language);
        if (status) params.set('status', status);
        if (party) params.set('party', party);
        if (scope) params.set('scope', scope);
        if (sort !== 'monthly') params.set('sort', sort);
        history.replaceState(null, '', params.size ? `?${params}` : location.pathname);
    };

    // Restore filters from the URL so filtered views are shareable.
    const params = new URLSearchParams(location.search);
    field('search').value = params.get('q') ?? '';
    field('language').value = params.get('language') ?? '';
    field('status').value = params.get('status') ?? '';
    field('party').value = params.get('party') ?? '';
    field('scope').value = params.get('scope') ?? '';
    sortSelect.value = params.get('sort') ?? 'monthly';

    filters.addEventListener('input', apply);
    filters.addEventListener('change', apply);

    if (params.size) apply();
}

// "Check your composer.json": posts the pasted file to the API and lists a verdict per dependency.
const composerPlan = document.querySelector('[data-composer-plan]');

if (composerPlan) {
    const form = composerPlan.querySelector('[data-composer-form]');
    const error = composerPlan.querySelector('[data-composer-error]');
    const result = composerPlan.querySelector('[data-composer-result]');
    const rows = composerPlan.querySelector('[data-composer-rows]');
    const summary = composerPlan.querySelector('[data-composer-summary]');

    // Full class strings so Tailwind keeps them.
    const verdicts = {
        ready: ['Ported', 'bg-emerald-600 text-white'],
        'in-progress': ['In progress', 'bg-amber-400 text-black'],
        'built-in': ['Built in', 'bg-sky-600 text-white'],
        'not-needed': ['Not needed', 'bg-zinc-300 text-black'],
        framework: ['Framework', 'bg-zinc-300 text-black'],
        'use-library': ['Use a library', 'bg-teal-600 text-white'],
        'similar-only': ['Similar only', 'bg-amber-200 text-black'],
        missing: ['Needs port', 'bg-rose-600 text-white'],
        unknown: ['Not listed', 'bg-zinc-100 text-black ring-1 ring-inset ring-black'],
    };

    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text) node.textContent = text;
        return node;
    };

    const link = (option) => {
        const wrapper = element('div', 'flex flex-wrap items-center gap-x-1.5');
        const anchor = element('a', 'font-medium hover:text-red-600 hover:underline', option.name);
        anchor.href = option.url;
        anchor.target = '_blank';
        anchor.rel = 'noopener';
        wrapper.append(anchor);
        const labels = [option.official ? 'Official' : null, option.relation_label, option.general_purpose ? 'General-purpose' : null, option.verified?.length ? 'Verified' : null].filter(Boolean);
        if (labels.length) wrapper.append(element('span', 'text-[11px] text-zinc-500', `(${labels.join(' · ').toLowerCase()})`));
        return wrapper;
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.textContent = '';

        let composer;
        try {
            composer = JSON.parse(form.elements.composer.value);
        } catch {
            error.textContent = "That isn't valid JSON.";
            return;
        }

        const response = await fetch(`${composerPlan.dataset.endpoint}?language=${encodeURIComponent(form.elements.language.value)}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ composer }),
        });
        const body = await response.json();

        if (!response.ok) {
            error.textContent = body.message ?? 'Something went wrong.';
            return;
        }

        const plan = body.data;
        rows.replaceChildren();

        for (const dependency of plan.dependencies) {
            const row = element('tr', 'grid grid-cols-2 gap-x-3 gap-y-1 py-3 align-top lg:table-row');
            const name = element('td', 'font-mono text-xs font-bold lg:py-3 lg:pr-4', dependency.package);
            if (dependency.dev) name.append(element('span', 'ml-1 font-sans font-normal text-zinc-500', 'dev'));

            const [label, classes] = verdicts[dependency.verdict] ?? [dependency.verdict, ''];
            const verdict = element('td', 'lg:py-3 lg:pr-4');
            verdict.append(element('span', `inline-flex px-2 py-1 text-xs/3.5 font-bold whitespace-nowrap ${classes}`, label));

            const closest = element('td', 'col-span-2 text-xs lg:py-3 lg:pr-4');
            const best = dependency.best ?? dependency.options?.[0];
            if (best) closest.append(link(best));
            for (const option of (dependency.also_consider ?? []).slice(0, best ? 1 : 3)) {
                const also = link(option);
                also.prepend(element('span', 'text-zinc-500', best ? 'Also:' : 'Similar:'));
                closest.append(also);
            }

            const notes = element('td', 'col-span-2 text-xs text-zinc-700 lg:py-3 dark:text-zinc-300');
            for (const text of [...(dependency.gaps ?? []), dependency.gaps?.length ? null : dependency.notes, dependency.built_in].filter(Boolean)) {
                // Notes mark commands and names with backticks; show those as code.
                const paragraph = element('p');
                text.split('`').forEach((part, index) => paragraph.append(index % 2 ? element('code', 'font-mono', part) : part));
                notes.append(paragraph);
            }

            row.append(name, verdict, closest, notes);
            rows.append(row);
        }

        const counts = Object.entries(plan.summary).map(([key, count]) => `${count} ${(verdicts[key]?.[0] ?? key).toLowerCase()}`);
        summary.textContent = `${plan.dependencies.length} dependencies: ${counts.join(', ')}.`;
        result.classList.remove('hidden');
    });
}
