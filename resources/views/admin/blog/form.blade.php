@extends('layouts.admin')
@php
    $isNew = ! $post->exists;
    $val = fn ($key, $default = '') => old($key, $post->{$key} ?? $default);
    $takeaways = old('takeaways', $post->takeaways ?: []);
    $faqs = old('faqs', $post->faqs ?: []);
    $takeaways = array_values($takeaways) ?: [''];
    $published = old('published_at', optional($post->published_at)->format('Y-m-d\TH:i'));
    $tagsText = old('tags', implode(', ', (array) $post->tags));
@endphp
@section('title', $isNew ? 'Add article' : 'Edit article')
@section('heading', $isNew ? 'Add article' : 'Edit article')
@section('actions')
    @unless($isNew)
        <a class="btn ghost" href="{{ route('admin.blog.preview', $post) }}" target="_blank">Preview (noindex)</a>
        @if($post->isPublic())<a class="btn ghost" href="{{ $post->url }}" target="_blank">View live ↗</a>@endif
    @endunless
    <a class="btn ghost" href="{{ route('admin.blog.index') }}">← All articles</a>
@endsection

@section('content')
<form method="POST" enctype="multipart/form-data" class="blog-form" id="postForm"
      action="{{ $isNew ? route('admin.blog.store') : route('admin.blog.update', $post) }}"
      data-brand="{{ $brand }}" data-domain="{{ $domain }}">
    @csrf
    @unless($isNew) @method('PUT') @endunless

    <div class="bf-main">
        {{-- ── Content ── --}}
        <div class="card form-card">
            <div class="field">
                <label for="f_title">Title <em>*</em> <span class="count" data-count-for="f_title" data-min="0" data-max="70"></span></label>
                <input id="f_title" type="text" name="title" value="{{ $val('title') }}" maxlength="70" required>
                <small>This is the page’s H1. Max 70 characters.</small>
            </div>
            <div class="field">
                <label for="f_slug">URL slug</label>
                <div class="slugrow"><span class="muted">/blog/</span><input id="f_slug" type="text" name="slug" value="{{ $val('slug') }}" placeholder="auto from title"></div>
                <small>Lowercase letters, numbers and hyphens. Changing a live slug keeps the old URL working with a 301 redirect.</small>
            </div>
            <div class="field">
                <label for="f_excerpt">Excerpt</label>
                <textarea id="f_excerpt" name="excerpt" rows="3">{{ $val('excerpt') }}</textarea>
                <small>Shown on cards, in the feed and used as the meta description when that is blank.</small>
            </div>

            <div class="field">
                <label>Key takeaways <small class="inl">shown in a box at the top of the article</small></label>
                <div class="repeat" id="takeaways" data-name="takeaways">
                    @foreach($takeaways as $i => $t)
                        <div class="rep-row"><input type="text" name="takeaways[{{ $i }}]" value="{{ $t }}" maxlength="300" placeholder="One short takeaway"><button type="button" class="rm-row" aria-label="Remove">✕</button></div>
                    @endforeach
                </div>
                <button type="button" class="btn ghost sm" data-add="takeaways">+ Add takeaway</button>
            </div>

            <div class="field">
                <label for="edSurface">Article body</label>
                <div class="editor" id="editor" data-upload="{{ route('admin.blog.upload') }}" data-csrf="{{ csrf_token() }}">
                    <div class="ed-bar" role="toolbar" aria-label="Formatting">
                        <button type="button" data-block="h2" title="Heading 2">H2</button>
                        <button type="button" data-block="h3" title="Heading 3">H3</button>
                        <button type="button" data-block="p" title="Paragraph">P</button>
                        <span class="sep"></span>
                        <button type="button" data-cmd="bold" title="Bold"><b>B</b></button>
                        <button type="button" data-cmd="italic" title="Italic"><i>I</i></button>
                        <button type="button" data-cmd="underline" title="Underline"><u>U</u></button>
                        <span class="sep"></span>
                        <button type="button" data-cmd="insertUnorderedList" title="Bulleted list">• List</button>
                        <button type="button" data-cmd="insertOrderedList" title="Numbered list">1. List</button>
                        <button type="button" data-block="blockquote" title="Quote">“ Quote</button>
                        <button type="button" data-action="table" title="Insert table">Table</button>
                        <span class="sep"></span>
                        <button type="button" data-action="link" title="Link">Link</button>
                        <button type="button" data-cmd="unlink" title="Remove link">Unlink</button>
                        <button type="button" data-action="image" title="Upload image">Image</button>
                        <input type="file" id="edFile" accept="image/jpeg,image/png,image/webp" hidden>
                        <span class="sep"></span>
                        <button type="button" data-action="source" id="edSourceBtn" title="Edit HTML source">&lt;/&gt; HTML</button>
                    </div>
                    <div class="ed-surface" id="edSurface" contenteditable="true" spellcheck="true"></div>
                    <textarea name="body" id="edSource" class="mono ed-source" rows="18" spellcheck="false">{{ $val('body') }}</textarea>
                </div>
                <small>H2/H3 headings build the table of contents. Scripts, iframes, styles and event handlers are removed when you save. Images are converted to WebP.</small>
            </div>

            <div class="field">
                <label>FAQs <small class="inl">shown on the page and in FAQ structured data — plain text</small></label>
                <div class="repeat" id="faqs" data-name="faqs">
                    @foreach($faqs as $i => $f)
                        <div class="rep-row faq">
                            <div><input type="text" name="faqs[{{ $i }}][question]" value="{{ $f['question'] ?? '' }}" maxlength="300" placeholder="Question">
                            <textarea name="faqs[{{ $i }}][answer]" rows="2" placeholder="Answer">{{ $f['answer'] ?? '' }}</textarea></div>
                            <button type="button" class="rm-row" aria-label="Remove">✕</button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn ghost sm" data-add="faqs">+ Add FAQ</button>
            </div>
        </div>

        {{-- ── Search & social ── --}}
        <div class="card form-card" id="seoCard">
            <h2>Search &amp; social <span class="muted small">leave blank to auto-generate</span></h2>

            <div class="serp" aria-label="Google preview">
                <div class="serp-url"><span id="serpDomain">{{ $domain }}</span> › blog › <span id="serpSlug">{{ $val('slug') ?: 'your-article' }}</span></div>
                <div class="serp-title" id="serpTitle"></div>
                <div class="serp-desc" id="serpDesc"></div>
            </div>

            <div class="field">
                <label for="f_seo_title">SEO title <span class="count" data-count-for="f_seo_title" data-min="50" data-max="60"></span></label>
                <input id="f_seo_title" type="text" name="seo_title" value="{{ $val('seo_title') }}" placeholder="Default: {{ $brand }} title pattern">
                <small>About 50–60 characters. Blank = “Article title | {{ $brand }}”.</small>
            </div>
            <div class="field">
                <label for="f_meta">Meta description <span class="count" data-count-for="f_meta" data-min="140" data-max="160" data-hard="300"></span></label>
                <textarea id="f_meta" name="meta_description" rows="3" maxlength="300">{{ $val('meta_description') }}</textarea>
                <small>About 140–160 characters (hard limit 300). Blank = the excerpt.</small>
            </div>
            <div class="field">
                <label for="f_kw">Focus keyword</label>
                <input id="f_kw" type="text" name="focus_keyword" value="{{ $val('focus_keyword') }}">
                <small id="kwHint"></small>
            </div>
            <div class="field">
                <label for="f_canon">Canonical URL</label>
                <input id="f_canon" type="text" name="canonical" value="{{ $val('canonical') }}" placeholder="Default: this article’s own URL">
                <small>Only set this if the same content lives at another address. Absolute https URL.</small>
            </div>
            <div class="field">
                <label class="switch"><input type="hidden" name="noindex" value="0"><input type="checkbox" name="noindex" value="1" @checked((string) $val('noindex', 0) === '1')><i></i><span>Hide from search engines (noindex) and from the sitemap, feed and llms.txt</span></label>
            </div>
            <div class="field">
                <label for="f_og">Social share image (1200×630 recommended)</label>
                <div class="imgfield">
                    @if($post->og_image_path)<div class="thumb"><img src="{{ img($post->og_image_path) }}" alt=""><label class="rm"><input type="checkbox" name="remove_og_image" value="1"> Remove</label></div>@endif
                    <input id="f_og" type="file" name="og_image" accept="image/jpeg,image/png,image/webp">
                </div>
                <small>Blank = the featured image.</small>
            </div>
        </div>
    </div>

    <aside class="bf-side">
        <div class="card">
            <h2>Publish</h2>
            <div class="field">
                <label for="f_status">Status</label>
                <select id="f_status" name="status">
                    <option value="draft" @selected($val('status', 'draft') === 'draft')>Draft</option>
                    <option value="published" @selected($val('status', 'draft') === 'published')>Published</option>
                </select>
            </div>
            <div class="field">
                <label for="f_pub">Publish date &amp; time</label>
                <input id="f_pub" type="datetime-local" name="published_at" value="{{ $published }}">
                <small>A future date schedules the article. Times are {{ config('app.timezone') }}. Blank = now when published.</small>
            </div>
            <div class="field">
                <label for="f_author">Author</label>
                <select id="f_author" name="author_id">
                    <option value="">— Choose —</option>
                    @foreach($authors as $a)
                        <option value="{{ $a->id }}" @selected((string) $val('author_id') === (string) $a->id)>{{ $a->name }}{{ $a->verified ? '' : ' (not verified)' }}</option>
                    @endforeach
                </select>
                <small>Only verified authors’ articles are public. <a href="{{ route('admin.resource.index', 'content_authors') }}">Manage authors</a></small>
            </div>
            <div class="field">
                <label for="f_cat">Category</label>
                <select id="f_cat" name="blog_category_id">
                    <option value="">— None —</option>
                    @foreach($categories as $c)<option value="{{ $c->id }}" @selected((string) $val('blog_category_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach
                </select>
                <small><a href="{{ route('admin.resource.index', 'blog_categories') }}">Manage categories</a></small>
            </div>
            <div class="field">
                <label for="f_tags">Tags</label>
                <input id="f_tags" type="text" name="tags" value="{{ $tagsText }}" placeholder="seo, email marketing">
                <small>Comma separated. Each tag gets its own archive page.</small>
            </div>
            <div class="savebar-in">
                <button class="btn" type="submit">{{ $isNew ? 'Create article' : 'Save changes' }}</button>
            </div>
        </div>

        <div class="card">
            <h2>Featured image</h2>
            <div class="imgfield">
                @if($post->image)
                    <div class="thumb"><img src="{{ img($post->image) }}" alt="">
                        <label class="rm"><input type="checkbox" name="remove_image" value="1"> Remove</label></div>
                    @if($post->image_width)<small>{{ $post->image_width }} × {{ $post->image_height }} px</small>@endif
                @endif
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="field" style="margin-top:14px">
                <label for="f_alt">Alt text <em>*</em></label>
                <input id="f_alt" type="text" name="image_alt" value="{{ $val('image_alt') }}" maxlength="200">
                <small>Required whenever an image is set. JPG, PNG or WebP — converted to WebP, max 1600px wide.</small>
            </div>
        </div>

        @unless($isNew)
        <div class="card">
            <h2>Version history</h2>
            @forelse($revisions as $rev)
                <div class="rev">
                    <div><b>{{ $rev->created_at->format('M d, Y H:i') }}</b><div class="muted small">{{ optional($rev->user)->name ?: 'system' }}</div></div>
                    <button type="submit" class="btn ghost sm" form="restore-{{ $rev->id }}" onclick="return confirm('Restore this version? Your current version is saved in the history first.')">Restore</button>
                </div>
            @empty
                <p class="muted">No versions yet.</p>
            @endforelse
        </div>
        @endunless
    </aside>
</form>

@unless($isNew)
    @foreach($revisions as $rev)
        <form id="restore-{{ $rev->id }}" method="POST" action="{{ route('admin.blog.restore', [$post, $rev]) }}">@csrf</form>
    @endforeach
@endunless
@endsection

@push('scripts')
<script src="{{ asset('js/blog-editor.js') }}?v={{ filemtime(public_path('js/blog-editor.js')) }}"></script>
@endpush
