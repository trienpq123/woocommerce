<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex flex-col md:flex-row">
                        <!-- Left sidebar with user info and actions -->
                        <div class="w-full md:w-1/4 mb-6 md:mb-0 md:pr-6">
                            <div class="flex flex-col items-center text-center mb-6">
                                <div class="w-24 h-24 rounded-full overflow-hidden mb-4">
                                    <img src="{{ Auth::user()->avatar ? asset('storage/avatars/' . Auth::user()->avatar) : asset('assets/images/faces/face1.jpg') }}" 
                                        alt="Profile picture" class="w-full h-full object-cover">
                                </div>
                                <h3 class="text-lg font-medium">{{ Auth::user()->email }}</h3>
                                <p class="text-sm text-gray-500 mt-1">Last sign in {{ Auth::user()->last_login_at ? Auth::user()->last_login_at->diffForHumans() : '6 minutes ago' }}</p>
                                <p class="text-xs text-gray-400 mt-1">User ID: {{ Auth::user()->id }}</p>
                                <button class="mt-2 text-sm text-blue-600 hover:text-blue-800">Copy</button>
                            </div>
                            
                            <div class="border-t pt-4">
                                <ul class="space-y-2">
                                    <li>
                                        <a href="#" class="flex items-center text-gray-700 hover:text-blue-600">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                            </svg>
                                            Impersonate User
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#" class="flex items-center text-gray-700 hover:text-blue-600">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                            </svg>
                                            Change Password
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#" class="flex items-center text-red-500 hover:text-red-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                            </svg>
                                            Ban User
                                        </a>
                                    </li>
                                    <li>
                                        <a href="#" class="flex items-center text-red-500 hover:text-red-700">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            Delete User
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <!-- Main content area -->
                        <div class="w-full md:w-3/4">
                            <!-- Personal Information Section -->
                            <div class="bg-white rounded-lg border p-6 mb-6">
                                <h2 class="text-xl font-semibold mb-4">Personal Information</h2>
                                <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
                                    @csrf
                                    @method('patch')
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-1">First Name</label>
                                            <input type="text" id="first_name" name="first_name" value="{{ old('first_name', Auth::user()->first_name ?? 'Cameron') }}" 
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div>
                                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-1">Last Name</label>
                                            <input type="text" id="last_name" name="last_name" value="{{ old('last_name', Auth::user()->last_name ?? 'Williamson') }}" 
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                        <div class="flex">
                                            <input type="email" id="email" name="email" value="{{ old('email', Auth::user()->email) }}" 
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                Verified
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div>
                                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                                        <div class="flex">
                                            <input type="text" id="phone" name="phone" value="{{ old('phone', Auth::user()->phone ?? '(629) 555-0129') }}" 
                                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                Verified
                                            </span>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            
                            <!-- Social Media Section -->
                            <div class="bg-white rounded-lg border p-6 mb-6">
                                <h2 class="text-xl font-semibold mb-4">Social Media Account</h2>
                                <form class="space-y-4">
                                    <div>
                                        <label for="facebook" class="block text-sm font-medium text-gray-700 mb-1">Facebook</label>
                                        <input type="text" id="facebook" name="facebook" value="https://www.facebook.com/cameronw" 
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label for="instagram" class="block text-sm font-medium text-gray-700 mb-1">Instagram</label>
                                        <input type="text" id="instagram" name="instagram" value="https://www.instagram.com/cameronw" 
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <button type="button" class="inline-flex items-center px-4 py-2 bg-purple-600 text-white font-medium rounded-md hover:bg-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                            </svg>
                                            Add Social Media
                                        </button>
                                    </div>
                                </form>
                            </div>
                            
                            <!-- Other Information Section -->
                            <div class="bg-white rounded-lg border p-6">
                                <h2 class="text-xl font-semibold mb-4">Other</h2>
                                <form class="space-y-4">
                                    <div>
                                        <label for="web3_wallet" class="block text-sm font-medium text-gray-700 mb-1">Web3 Wallets</label>
                                        <input type="text" id="web3_wallet" name="web3_wallet" value="https://wpshout.com/" 
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                    
                                    <div>
                                        <label for="enterprise_account" class="block text-sm font-medium text-gray-700 mb-1">Enterprise Account</label>
                                        <input type="text" id="enterprise_account" name="enterprise_account" value="https://www" 
                                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
