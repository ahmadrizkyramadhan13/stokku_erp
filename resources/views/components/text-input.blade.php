@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 dark:border-[#242a2e] dark:bg-[#1c2023] dark:text-slate-100 dark:placeholder:text-slate-400 focus:border-emerald-500 focus:ring-emerald-500 rounded-md shadow-sm']) }}>
