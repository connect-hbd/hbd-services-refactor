<div class="space-y-4">
    <!-- First & Last Name -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="first_name" class="block text-sm font-medium text-slate-700 mb-1">
                First Name <span class="text-red-500">*</span>
            </label>
            <input type="text" id="first_name" name="first_name" placeholder="e.g. Tanvir" required
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
        </div>

        <div>
            <label for="last_name" class="block text-sm font-medium text-slate-700 mb-1">
                Last Name <span class="text-red-500">*</span>
            </label>
            <input type="text" id="last_name" name="last_name" placeholder="e.g. Ahmed" required
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
        </div>
    </div>

    <!-- Email & Phone -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">
                Email Address <span class="text-red-500">*</span>
            </label>
            <input type="email" id="email" name="email" placeholder="you@example.com" required
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
        </div>

        <div>
            <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">
                Phone Number <span class="text-red-500">*</span>
            </label>
            <input type="tel" id="phone" name="phone" placeholder="017XXXXXXXX" pattern="^[0-9+\-\s()]{7,20}$"
                title="Please enter a valid phone number" required
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
        </div>
    </div>

    <!-- City -->
    {{-- <div>
        <label for="full_address" class="block text-sm font-medium text-slate-700 mb-1">
            Which city are you from? <span class="text-red-500">*</span>
        </label>
        <input type="text" id="full_address" name="full_address" placeholder="e.g. Dhaka, Chattogram, Sylhet"
            required
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
    </div> --}}

  <x-form.searchable-select
    name="district_id"
    :options="$districts"
    placeholder="Select District"
    label="Select District"
/>

    <!-- Education & Institution -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="aq_exam_name" class="block text-sm font-medium text-slate-700 mb-1">
                Highest Level of Education <span class="text-red-500">*</span>
            </label>
            <select id="aq_exam_name" name="aq_exam_name" x-model="education" required
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20">
                <option value="" disabled selected>Select an option</option>
                <option value="SSC">SSC</option>
                <option value="HSC">HSC</option>
                <option value="Diploma">Diploma</option>
                <option value="O level">O level</option>
                <option value="A level">A level</option>
                <option value="Bachelor's">Bachelor's</option>
                <option value="Hon's">Hon's</option>
                <option value="Master's">Master's</option>
                <option value="MBBS">MBBS</option>
            </select>
        </div>

        <div class="transition-opacity duration-200" :class="education !== '' ? 'opacity-100' : 'opacity-45'">
            <label for="aq_college_name" class="block text-sm font-medium text-slate-700 mb-1">
                School / College / University Name <span class="text-red-500">*</span>
            </label>
            <input type="text" id="aq_college_name" name="aq_college_name"
                :placeholder="education !== '' ? 'Enter your ' + education +
                    ' institution name' : 'Select education level first'"
                :required="education !== ''" :disabled="education === ''"
                class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 transition focus:border-[#1968b2] focus:outline-none focus:ring-2 focus:ring-[#1968b2]/20 disabled:bg-slate-50 disabled:cursor-not-allowed">
        </div>
    </div>
</div>
