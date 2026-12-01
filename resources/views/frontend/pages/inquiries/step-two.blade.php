 <div class="space-y-4">
     <!-- English Proficiency Status -->
     <div>
         <label for="is_attend_english_proficiency_test" class="block text-sm font-medium text-slate-700 mb-1">
             Have you given IELTS / PTE / TOEFL? <span class="text-red-500">*</span>
         </label>
         <select id="is_attend_english_proficiency_test" name="is_attend_english_proficiency_test" x-model="hasEnglishTest"
             @change="resetEnglishFields()" :required="step === 2" :disabled="step !== 2"
             class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
             <option value="" disabled selected>Select an option</option>
             <option value="yes">Yes, I have my score</option>
             <option value="will_sit">No, planning to sit soon</option>
         </select>
     </div>

     <!-- English Test Name & Overall Score -->
     <div class="grid grid-cols-1 grid-rows-1 rounded-xl bg-slate-50 border border-slate-200/80 overflow-hidden">

         <!-- State 0: Empty / Not Selected -->
         <div class="col-start-1 row-start-1 p-4 flex items-center justify-center text-center transition-opacity duration-200"
             :class="hasEnglishTest === '' ? 'opacity-100 pointer-events-auto z-10' :
                 'opacity-0 pointer-events-none z-0'">
             <p class="text-xs sm:text-sm text-slate-400">
                 Select whether you have taken a test or plan to sit soon.
             </p>
         </div>

         <!-- State 1: YES -> Test Name & Overall Score -->
         <div class="col-start-1 row-start-1 p-4 grid grid-cols-1 sm:grid-cols-2 gap-4 items-start transition-opacity duration-200"
             :class="hasEnglishTest === 'yes' ? 'opacity-100 pointer-events-auto z-10' :
                 'opacity-0 pointer-events-none z-0'">
             <div>
                 <label for="ep_exam_name" class="block text-sm font-medium text-slate-700 mb-1">
                     Which Test have you given? <span class="text-red-500">*</span>
                 </label>
                 <select id="ep_exam_name" name="ep_exam_name" x-model="englishTestName"
                     :required="step === 2 && hasEnglishTest === 'yes'"
                     :disabled="step !== 2 || hasEnglishTest !== 'yes'"
                     class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
                     <option value="" disabled selected>Select test</option>
                     <option value="Ielts">IELTS</option>
                     <option value="Pte">PTE</option>
                     <option value="Toefl">TOEFL</option>
                     <option value="OIETC">OIETC</option>
                     <option value="Duolingo">Duolingo</option>
                 </select>
             </div>

             <div class="transition-opacity duration-200"
                 :class="englishTestName !== '' ? 'opacity-100' : 'opacity-45'">
                 <label for="ep_overall" class="block text-sm font-medium text-slate-700 mb-1">
                     Overall Score <span class="text-red-500">*</span>
                 </label>
                 <input type="number" step="0.1" min="0" max="160" id="ep_overall" name="ep_overall"
                     :placeholder="englishTestName !== '' ? 'Enter ' + englishTestName +
                         ' score' : 'Select test first'"
                     :required="step === 2 && hasEnglishTest === 'yes' &&
                         englishTestName !== ''"
                     :disabled="step !== 2 || hasEnglishTest !== 'yes' ||
                         englishTestName === ''"
                     class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20 disabled:bg-slate-100 disabled:cursor-not-allowed">
             </div>
         </div>

         <!-- State 2: NO -> Tentative Exam Date (No Past Dates) -->
         <div class="col-start-1 row-start-1 p-4 flex flex-col justify-center transition-opacity duration-200"
             :class="hasEnglishTest === 'will_sit' ? 'opacity-100 pointer-events-auto z-10' :
                 'opacity-0 pointer-events-none z-0'">
             <label for="ep_tentative_date" class="block text-sm font-medium text-slate-700 mb-1">
                 Tentative date you are planning to sit for the exam? <span class="text-red-500">*</span>
             </label>
             <input type="date" id="ep_tentative_date" name="ep_tentative_date" :min="today"
                 :required="step === 2 && hasEnglishTest === 'will_sit'"
                 :disabled="step !== 2 || hasEnglishTest !== 'will_sit'"
                 class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
             <p class="text-xs text-slate-500 mt-1.5">Past dates are disabled. Choose today or a
                 future date.</p>
         </div>

     </div>

     <!-- Study Destinations -->
     <div>
         <x-form.multi-select name="study_destinations[]" label="Study Destinations" :options="$countries
             ->map(
                 fn($country) => [
                     'id' => (string) $country->id,
                     'name' => $country->name,
                 ],
             )
             ->values()" :selected="old('study_destinations', $employee?->study_destinations ?? [])"
             placeholder="Select destinations..." />
     </div>

     <!-- Consent Checkbox -->
     <div class="flex items-start gap-3 pt-1">
         <input type="checkbox" id="consent" name="consent" value="1" :required="step === 2"
             :disabled="step !== 2"
             class="mt-1 h-4 w-4 rounded border-slate-300 text-[#1968b2] focus:ring-[#1968b2] cursor-pointer">
         <label for="consent" class="text-xs sm:text-sm text-slate-600 leading-relaxed cursor-pointer">
             I’m interested and agree to be contacted for confirmation.<span class="text-red-500">*</span>
         </label>
     </div>
 </div>
