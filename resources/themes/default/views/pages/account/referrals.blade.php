<div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="lg:grid lg:grid-cols-4 lg:gap-8">
        <div class="lg:col-span-1">
            @include('theme::partials.account-nav')
        </div>

        <div class="mt-8 lg:col-span-3 lg:mt-0">
            <h1 class="text-2xl font-bold">Refer a friend</h1>
            <p class="mt-1 text-sm text-gray-500">Invite a friend by email — you'll be rewarded once they place their first order.</p>

            <div class="mt-4 rounded-lg border border-gray-200 bg-white p-6 shadow-sm">
                <form wire:submit="invite" class="flex flex-wrap items-end gap-3">
                    <div class="flex-1">
                        <label class="mb-1 block text-sm font-medium text-gray-700">Friend's email</label>
                        <input type="email" wire:model="friendEmail" class="block w-full max-w-sm rounded-md border-gray-300 shadow-sm focus:border-gray-900 focus:ring-gray-900 sm:text-sm">
                        @error('friendEmail')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <button type="submit" class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary-hover">
                        Send invite
                    </button>
                </form>

                @if ($statusMessage)
                    <p class="mt-3 text-sm text-green-700">{{ $statusMessage }}</p>
                @endif
            </div>

            <div class="mt-6 rounded-lg border border-gray-200 bg-white shadow-sm">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Friend</th>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wide text-gray-500">Status</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wide text-gray-500">Reward</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($referrals as $referral)
                            <tr>
                                <td class="px-4 py-3 text-sm text-gray-900">{{ $referral->referredUser->name ?? $referral->referred_email }}</td>
                                <td class="px-4 py-3 text-sm text-gray-500">{{ str($referral->status->value)->title() }}</td>
                                <td class="px-4 py-3 text-right text-sm text-gray-900">{{ $referral->reward_paise?->format() ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-3 text-sm text-gray-500">You haven't invited anyone yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
