<div class="acos-login grid min-h-dvh bg-zinc-100 lg:grid-cols-2">
    <section class="relative hidden overflow-hidden bg-zinc-950 p-12 lg:flex lg:flex-col lg:justify-between">
        <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-amber-400/20 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 -left-24 h-96 w-96 rounded-full bg-emerald-400/10 blur-3xl" aria-hidden="true"></div>

        <div class="relative flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-400 text-lg font-black text-zinc-950">A</span>
            <div>
                <p class="text-lg font-semibold tracking-tight text-white">ACOS-ERP</p>
                <p class="text-[11px] uppercase tracking-[0.2em] text-zinc-400">gestão empresarial</p>
            </div>
        </div>

        <div class="relative max-w-md">
            <h1 class="text-4xl font-semibold leading-tight tracking-tight text-white">
                Sua empresa inteira<br>
                <span class="text-amber-400">em um só painel.</span>
            </h1>
            <p class="mt-4 text-sm leading-relaxed text-zinc-400">
                Cadastros, estoque, financeiro e operação organizados com segurança, histórico e controle por empresa.
            </p>

            <ul class="mt-8 space-y-3 text-sm text-zinc-300">
                <li class="flex items-center gap-3"><span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span> Multiempresa com papéis e permissões por equipe</li>
                <li class="flex items-center gap-3"><span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span> Estoque, cadastros e financeiro integrados</li>
                <li class="flex items-center gap-3"><span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400" aria-hidden="true"></span> Auditoria de alterações e acesso protegido</li>
            </ul>
        </div>

        <p class="relative text-xs text-zinc-400">ACOS-ERP · gestão empresarial</p>
    </section>

    <section class="flex items-center justify-center bg-zinc-100 px-6 py-12">
        <div class="w-full max-w-sm">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-zinc-950 font-black text-amber-400">A</span>
                <div>
                    <p class="text-lg font-semibold tracking-tight text-zinc-950">ACOS-ERP</p>
                    <p class="text-[10px] uppercase tracking-[0.2em] text-zinc-600">gestão empresarial</p>
                </div>
            </div>

            <p class="text-xs font-semibold uppercase tracking-widest text-amber-700">Acesso ao painel</p>
            <h2 class="mt-1 text-2xl font-semibold tracking-tight text-zinc-950">Entrar no ACOS-ERP</h2>
            <p class="mt-1 text-sm text-zinc-600">Use o e-mail e a senha da sua equipe.</p>

            <div class="acos-login-form mt-6 border border-zinc-200 bg-white p-6">
                {{ $this->content }}
            </div>

            <p class="mt-8 text-center text-xs text-zinc-600">ACOS-ERP · ambiente protegido</p>
        </div>
    </section>
</div>
