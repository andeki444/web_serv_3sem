@extends('layout')

{{-- HW4: отдельная форма редактирования комментария для автора и модератора. --}}
@section('title', 'Редактирование комментария')

@section('content')
    <p><a href="{{ route('articles.show', $comment->article_id) }}">&larr; Вернуться к статье</a></p>
    <h1>Редактирование комментария</h1>

    <form action="{{ route('comments.update', $comment) }}" method="POST" style="max-width: 700px;">
        @csrf
        @method('PUT')

        <label for="comment-content" style="display: block; margin-bottom: 6px;">Текст комментария</label>
        <textarea id="comment-content" name="content" rows="6" required minlength="2" maxlength="1000"
                  aria-invalid="{{ $errors->has('content') ? 'true' : 'false' }}"
                  @error('content') aria-describedby="comment-content-error" @enderror
                  style="width: 100%; padding: 10px; box-sizing: border-box; border: 1px solid #767676; border-radius: 4px; font: inherit;">{{ old('content', $comment->content) }}</textarea>
        @error('content')
            <p id="comment-content-error" role="alert" style="color: #a52834;">{{ $message }}</p>
        @enderror

        @cannot('comments.moderate')
            <p style="color: #666;">После правки опубликованный комментарий снова отправится на модерацию.</p>
        @endcannot
        <button type="submit" style="background: #007bff; color: #fff; border: 0; padding: 10px 18px; border-radius: 4px; cursor: pointer; font: inherit;">Сохранить изменения</button>
    </form>
@endsection
