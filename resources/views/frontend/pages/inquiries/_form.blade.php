<div x-data="{
    step: 1,
    isSubmitting: false,
    isSubmitted: false,
    errorMessage: '',
    education: '',
    hasEnglishTest: '',
    englishTestName: '',
    today: new Date().toISOString().split('T')[0],
    resetTimer: null,

    resetEnglishFields() {
        if (this.hasEnglishTest !== 'yes') {
            this.englishTestName = '';
        }
    },

    nextStep() {
        this.errorMessage = '';
        const step1Fields = this.$refs.step1.querySelectorAll('input:not([disabled]), select:not([disabled])');
        for (const field of step1Fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return;
            }
        }
        this.step = 2;
    },

    prevStep() {
        this.errorMessage = '';
        this.step = 1;
    },

    startSuccessCountdown() {
        clearTimeout(this.resetTimer);
        this.resetTimer = setTimeout(() => {
            this.resetAll();
        }, 3500);
    },

    async submitForm() {
        this.errorMessage = '';
        if (!this.$refs.form.checkValidity()) {
            this.$refs.form.reportValidity();
            return;
        }

        this.isSubmitting = true;

        try {
            const formData = new FormData(this.$refs.form);
            const response = await fetch(this.$refs.form.action || window.location.href, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': formData.get('_token')
                },
                body: formData
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                if (data.errors) {
                    const firstError = Object.values(data.errors)[0][0];
                    throw new Error(firstError);
                }
                throw new Error(data.message || 'Something went wrong. Please try again.');
            }

            this.isSubmitted = true;
            this.startSuccessCountdown();
        } catch (err) {
            this.errorMessage = err.message;
        } finally {
            this.isSubmitting = false;
        }
    },

    resetAll() {
        clearTimeout(this.resetTimer);
        this.resetTimer = null;
        this.$refs.form.reset();
        this.education = '';
        this.hasEnglishTest = '';
        this.englishTestName = '';
        this.errorMessage = '';
        this.isSubmitted = false;
        this.step = 1;
    }
}" class="relative">

    <!-- Blurred & Locked Form Layer -->
    <div class="transition-all duration-300"
        :class="isSubmitted ? 'blur-xs opacity-45 pointer-events-none select-none' : ''">

        <!-- Header & Step Progress Indicator -->
        <div class="mb-6">
            <div class="flex items-center justify-between mb-3">
                <div>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5"
                        x-text="step === 1 ? 'Step 1 of 2 — Personal & Academic Info' : 'Step 2 of 2 — English Proficiency & Preferences'">
                    </p>
                </div>
                <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-[#1968b2]/10 text-[#1968b2]"
                    x-text="step === 1 ? '50%' : '100%'">
                </span>
            </div>

            <!-- Progress Bar -->
            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-[#1968b2] transition-all duration-300 ease-out rounded-full"
                    :style="step === 1 ? 'width: 50%' : 'width: 100%'">
                </div>
            </div>
        </div>

        <!-- Global Error Alert -->
        <div x-show="errorMessage !== ''" x-transition style="display: none;"
            class="mb-4 p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm flex items-start gap-2.5">
            <svg class="w-4 h-4 shrink-0 mt-0.5 text-red-500" fill="none" stroke="currentColor"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span x-text="errorMessage"></span>
        </div>

        <!-- Main Form (No Reload) -->
        <form id="event-form" action="{{ route('inquiries.store') }}" method="POST" x-ref="form"
            @submit.prevent="submitForm()" novalidate>
            @csrf
            <input type="text" name="form_type" value="{{ $formType ?? 'inquiry' }}" hidden>

            <div class="grid grid-cols-1 grid-rows-1 min-h-102.5">

                <!-- ==================== STEP 1 ==================== -->
                <div x-ref="step1"
                    class="col-start-1 row-start-1 flex flex-col justify-between transition-all duration-300 ease-out"
                    :class="step === 1 ? 'opacity-100 translate-x-0 pointer-events-auto z-10' :
                        'opacity-0 -translate-x-4 pointer-events-none z-0'">

                    @include('frontend.pages.inquiries.step-one')

                    <!-- Step 1 Footer -->
                    <div class="pt-6 mt-auto border-t border-slate-100 flex justify-end">
                        <button type="button" @click="nextStep()"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-lg bg-[#1968b2] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#155b9d] focus:outline-none focus:ring-2 focus:ring-[#1968b2] focus:ring-offset-2 cursor-pointer">
                            <span>Continue</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- ==================== STEP 2 ==================== -->
                <div x-ref="step2"
                    class="col-start-1 row-start-1 flex flex-col justify-between transition-all duration-300 ease-out"
                    :class="step === 2 ? 'opacity-100 translate-x-0 pointer-events-auto z-10' :
                        'opacity-0 translate-x-4 pointer-events-none z-0'">

                    @include('frontend.pages.inquiries.step-two')

                    <!-- Step 2 Footer Buttons -->
                    <div
                        class="pt-6 mt-auto border-t border-slate-100 flex items-center justify-between gap-3">
                        <button type="button" @click="prevStep()" :disabled="isSubmitting"
                            class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-200 disabled:opacity-50 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M15 19l-7-7 7-7" />
                            </svg>
                            <span>Back</span>
                        </button>

                        <button type="submit" :disabled="isSubmitting"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#1968b2] px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#155b9d] focus:outline-none focus:ring-2 focus:ring-[#1968b2] focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                            <svg x-show="!isSubmitting" class="w-4 h-4" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                            <svg x-show="isSubmitting" style="display: none;" class="w-4 h-4 animate-spin"
                                fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10"
                                    stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span x-text="isSubmitting ? 'Submitting...' : 'Register Now'"></span>
                        </button>
                    </div>
                </div>

            </div>
        </form>
    </div>

    <!-- ==================== SUCCESS OVERLAY (NO RELOAD) ==================== -->
    <div x-show="isSubmitted" x-transition.opacity.duration.300ms style="display: none;"
        class="absolute inset-0 z-20 flex items-center justify-center rounded-xl bg-white/80 backdrop-blur-xs p-6">
        <div class="py-8 text-center space-y-4 max-w-md mx-auto">
            <div
                class="w-16 h-16 mx-auto rounded-full bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-600">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                        d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h4 class="text-xl font-bold text-slate-800">Registration Successful!</h4>
            <p class="text-sm text-slate-500 leading-relaxed">
                Thank you for registering. Our study abroad counselling team has received your details and will contact you
                shortly.
            </p>
         
        </div>
    </div>

</div>