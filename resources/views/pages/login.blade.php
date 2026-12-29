<x-base title="Anmelden" auth="guest">
<main id="main" class="container py-5" style="max-width: 440px" x-data="login">
    <h1 class="h3 mb-4 text-center"><i class="bi bi-trophy me-2" aria-hidden="true"></i>{{ config('club.name') }}</h1>
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <form x-show="step === 'password'" @submit.prevent="submitPassword" novalidate>
                <h2 class="h5 mb-3">Anmelden</h2>
                <div class="mb-3">
                    <label for="email" class="form-label">E-Mail-Adresse</label>
                    <input id="email" type="email" class="form-control" :class="{'is-invalid': invalid('email')}" x-model="email"
                        autocomplete="username" inputmode="email" required autofocus>
                    <div class="invalid-feedback" x-text="error('email')"></div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Passwort</label>
                    <input id="password" type="password" class="form-control" :class="{'is-invalid': invalid('password')}" x-model="password"
                        autocomplete="current-password" required>
                    <div class="invalid-feedback" x-text="error('password')"></div>
                </div>
                <button class="btn btn-success w-100" :disabled="busy">Weiter</button>
            </form>

            <form x-show="step === 'setup'" x-cloak @submit.prevent="submitCode" novalidate>
                <h2 class="h5 mb-3">Zwei-Faktor-Anmeldung einrichten</h2>
                <p>Für Ihr Konto ist die Anmeldung mit einem zweiten Faktor vorgeschrieben. Scannen Sie den Code mit einer Authenticator-App
                    (zum Beispiel FreeOTP, Aegis, Google oder Microsoft Authenticator) und geben Sie den angezeigten sechsstelligen Code ein.</p>
                <div class="qr text-center mb-2" x-html="setup?.qr_svg"></div>
                <p class="small text-body-secondary text-break">Schlüssel zum Abtippen: <code x-text="setup?.secret"></code></p>
                <div class="mb-3">
                    <label for="setup-code" class="form-label">Code aus der App</label>
                    <input id="setup-code" x-ref="code" type="text" inputmode="numeric" autocomplete="one-time-code" class="form-control"
                        :class="{'is-invalid': invalid('code')}" x-model="code" maxlength="8" required>
                    <div class="invalid-feedback" x-text="error('code')"></div>
                </div>
                <button class="btn btn-success w-100" :disabled="busy">Einrichten und anmelden</button>
            </form>

            <form x-show="step === 'code'" x-cloak @submit.prevent="submitCode" novalidate>
                <h2 class="h5 mb-3">Bestätigungscode</h2>
                <p>Geben Sie den sechsstelligen Code aus Ihrer Authenticator-App ein.</p>
                <div class="mb-3">
                    <label for="code" class="form-label">Code</label>
                    <input id="code" x-ref="code" type="text" inputmode="numeric" autocomplete="one-time-code" class="form-control form-control-lg text-center"
                        :class="{'is-invalid': invalid('code')}" x-model="code" maxlength="8" required>
                    <div class="invalid-feedback" x-text="error('code')"></div>
                </div>
                <button class="btn btn-success w-100" :disabled="busy">Anmelden</button>
                <button type="button" class="btn btn-link w-100 mt-2" @click="step = 'password'; code = ''">Zurück</button>
            </form>
        </div>
    </div>
</main>
</x-base>
