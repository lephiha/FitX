<template>
  <div class="min-h-screen bg-zinc-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    <div class="sm:mx-auto sm:w-full sm:max-w-md">
      <h2 class="mt-6 text-center text-3xl font-extrabold text-zinc-900 tracking-tight">
        FitX Admin Portal
      </h2>
      <p class="mt-2 text-center text-sm text-zinc-600">
        Enterprise System Dashboard
      </p>
    </div>

    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
      <div class="bg-white py-8 px-4 border border-zinc-200 shadow-xs sm:rounded-lg sm:px-10">
        <slot />
      </div>
    </div>
  </div>
</template>
