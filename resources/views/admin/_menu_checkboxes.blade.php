@foreach(\App\Services\ClientMenu::items() as $key => $item)
    <label class="flex items-center gap-3 border rounded-lg px-3 py-2 text-sm cursor-pointer hover:bg-slate-50 has-[:checked]:border-indigo-300 has-[:checked]:bg-indigo-50"><input type="checkbox" name="menus[]" value="{{ $key }}" class="w-4 h-4 accent-indigo-600" @checked($shown($key))><span class="w-5 text-center">{{ $item['icon'] }}</span>{{ $item['label'] }}</label>
@endforeach
