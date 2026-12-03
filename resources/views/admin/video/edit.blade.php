@extends('adminlte::page')

@section('title', '動画管理｜編集')

@section('css')
	<link rel="stylesheet" href="{{ asset('css/adminlte/video.css') }}">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tempusdominus-bootstrap-4/5.39.0/css/tempusdominus-bootstrap-4.min.css" />
@stop

@section('classes_body', 'page-edit')

@section('content_header')
	<div class="tit-box" style="position: relative;">
		<h1>動画管理｜編集</h1>
		<div class="date-box">
			<p class="created-at">新規作成日時：{{ $video->created_at->format('Y-m-d H:i') }}</p>
			<p class="updated-at">更新日時：{{ $video->updated_at->format('Y-m-d H:i') }}</p>
		</div>
		<a href="{{ route('admin.video.index') }}" class="back-btn">
			<p>一覧に戻る</p>
		</a>
	</div>
@stop

@section('content')
	<form action="{{ route('admin.video.update', $video->id) }}" method="POST" enctype="multipart/form-data">
		@csrf
		@method('PUT')

		{{-- タイトル --}}
		<div class="d-block">
			<x-adminlte-input name="title" label="タイトル" label-class="required" placeholder="内規に従いタイトル入力" value="{{ old('title', $video->title) }}"/>
			<div class="form-note-box">
				<p>※ 管理用のタイトルです。</p>
				<p>※ 管理用のタイトルは、社内ルール（ 内規 ）の定めに従い入力してください。</p>
				<p>※ このタイトルはHP側には表示されません。</p>
			</div>
		</div>

		@php
			$expiredDate = $video->expired_at ? \Carbon\Carbon::parse($video->expired_at)->format('Y-m-d H:i') : null;
			$default_end_time = \Carbon\Carbon::now()->endOfDay()->format('Y-m-d H:i');
		@endphp
		{{-- 公開終了日時 --}}
		<div class="d-block period-box">
			<x-adminlte-input-date name="expired_at" label="公開終了日時"
				:config="[
					'format' => 'YYYY-MM-DD HH:mm',
					'defaultDate' => $default_end_time,
					'display' => [
						'keepOpen' => false,
						'buttons' => [
							'close' => true
						]
					]
				]"
				value="{{ old('expired_at', $expiredDate) }}">
				<x-slot name="prependSlot">
					<div class="input-group-text bg-gradient-info">
						<i class="fas fa-calendar-alt"></i>
					</div>
				</x-slot>
			</x-adminlte-input-date>
			<div class="form-note-box">
				<p>※ 時間の初期値は「 23:59 」です。変更する場合は手動で任意の時間に設定してください。</p>
				<p>※ 時間の秒数設定はありませんが、設定した時間（ 分 ）の「 00秒 」時点で公開終了となります。</p>
				<p>※ 「 公開終了日時 」が公開終了（ 期間満了 ）になるとHP側で表示されません。</p>
				<p>※ 「 公開終了日時 」は、未設定も可能です。</p>
			</div>
		</div>

		{{-- 公開する動画 --}}
		@php
			$videoFileName = old('filename', $video->filename ?? null);
			$initialVideoUrl = $videoFileName ? asset('video/uploader/' . $videoFileName . '.mp4') : null;
		@endphp
		<input type="hidden" name="delete_video" value="0">
		<div id="video" class="d-block">
			<div class="form-group">
				<label class="required">公開する動画</label>
				<div class="file-upload-box">
					<label class="file-upload-label">
						<img v-if="!videoPreview" class="plus-icon" src="{{ asset('image/adminlte/video/plus-icon.svg') }}" alt="">
						<!-- <img v-if="!videoPreview" class="video-icon" src="{{ asset('image/adminlte/video/video-icon.svg') }}" alt=""> -->
						<video v-else class="preview-video" :src="videoPreview" controls></video>
						<input type="file" name="video" accept="video/mp4,video/webm" @change="previewVideo">
					</label>
					<img v-if="videoPreview" class="preview-close-btn" src="{{ asset('image/adminlte/video/preview-close-btn.svg') }}" alt="" @click="resetPreview">
				</div>
			</div>
			<div class="form-note-box">
				<p>※ 動画のファイル形式は「 MP4（ .mp4 ）」推奨。</p>
				<p>※ 動動画のファイルサイズは「 10MB以下 」推奨。</p>
				<p>※ 以下、動画の制作推奨値。<br>　・アスペクト比　　9：16<br>　・フレーム幅　　　540px<br>　・フレーム高　　　960px<br>　・フレームレート　30fps</p>
			</div>
			<span v-if="errorMessage" class="invalid-feedback d-block">
				<strong v-text="errorMessage"></strong>
			</span>
			@error('video')
				<span class="invalid-feedback d-block" role="alert">
					<strong>{{ $message }}</strong>
				</span>
			@enderror
		</div>

		<div class="d-block readonly">
			<x-adminlte-input id="filename_display" name="filename_display" label="ファイル名" value="{{ old('filename', $video->filename) }}" readonly/>
			<input type="hidden" name="filename" value="{{ old('filename', $video->filename) }}">
			<div class="form-note-box">
				<p>※ 動画ファイルをアップロードした時点でローカル側で設定していた動画のファイル名が自動反映されます。</p>
				<p>※ 自動反映されたファイル名は、動画ファイルをアップロードした後に変更することはできません。</p>
			</div>
		</div>

		<div class="d-block readonly">
			<x-adminlte-input id="next_id_display" name="next_id_display" label="管理No," value="{{ sprintf('%04d', $video->id) }}" readonly/>
			<div class="form-note-box">
				<p>※ 動画ファイルをアップロードした時点でサーバ側に自動登録される管理用のNo,（ 通番 ）です。</p>
				<p>※ 自動登録された管理No,は、動画ファイルをアップロードした後に変更することはできません。</p>
			</div>
		</div>

		{{-- ファイル名 --}}
<!-- 		<div class="d-block">
			<x-adminlte-input name="filename" label="ファイル名" label-class="required" placeholder="ファイル名" value="{{ old('filename', $video->filename) }}"/>
			<div class="form-note-box">
				<p>※ アルファベット、数字、-（ ハイフン ）のみ使用可能です。</p>
			</div>
		</div> -->

		{{-- ボタンラベル --}}
		<div class="d-block">
			<x-adminlte-input name="btn_title" label="ボタンラベル" label-class="required" placeholder="内規に従いラベルを入力" value="{{ old('btn_title', $video->btn_title) }}"/>
			<div class="form-note-box">
				<p>※ ボタンラベルは、社内ルール（ 内規 ）の定めに従い入力してください。</p>
				<p>※ 上部「 公開する動画 」の実質的なタイトルです。</p>
				<p>※ 上部「 公開する動画 」がHP側にて表示される際のボタン内の文言です。</p>
				<p>※ （ 全半角関係なく ）11文字以内で入力してください。</p>
			</div>
		</div>

		<script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
		<script>
			const initialVideoUrl = @json($initialVideoUrl);
			const { createApp, ref } = Vue;
			createApp({
				setup() {
					const videoPreview = ref(initialVideoUrl);
					const errorMessage = ref('');
					const allowedExtensions = ['mp4', 'webm'];

					const previewVideo = (event) => {
						const file = event.target.files[0];
						if (!file) {
							resetFileInput();
							return;
						}
						const extension = file.name.split('.').pop().toLowerCase();
						if (!allowedExtensions.includes(extension)) {
							videoPreview.value = null;
							errorMessage.value = '対応している動画形式は「 mp4 / webm 」のいずれかです。';
							resetFileInput();
							return;
						}
						if (file.size > 10 * 1024 * 1024) {
							errorMessage.value = 'ファイルサイズが10MBを超えています。';
							resetFileInput();
							return;
						}
						errorMessage.value = '';

						const nameWithoutExtension = file.name.substring(0, file.name.lastIndexOf('.'));
						const displayInput = document.querySelector('#filename_display');
						if (displayInput) displayInput.value = nameWithoutExtension;
						const hiddenInput = document.querySelector('input[type="hidden"][name="filename"]');
						if (hiddenInput) hiddenInput.value = nameWithoutExtension;

						const reader = new FileReader();
						reader.onload = e => {
							videoPreview.value = e.target.result;
							errorMessage.value = '';
						};
						reader.readAsDataURL(file);
					};

					const resetPreview = () => {
						videoPreview.value = null;
						errorMessage.value = '';
						resetFileInput();
						const deleteFlag = document.querySelector('input[name="delete_video"]');
						if (deleteFlag) {
							deleteFlag.value = '1';
						}
						const displayInput = document.querySelector('#filename_display');
						if (displayInput) displayInput.value = '';
						const hiddenInput = document.querySelector('input[type="hidden"][name="filename"]');
						if (hiddenInput) hiddenInput.value = '';
					};
					const resetFileInput = () => {
						const fileInput = document.querySelector('input[name="video"]');
						if (fileInput) {
							fileInput.value = '';
						}
					};

					return {
						videoPreview,
						errorMessage,
						previewVideo,
						resetPreview
					};
				}
			}).mount('#video');
		</script>

		{{-- スタンバイ --}}
        <div class="d-block">
            <div class="form-group">
                <label>スタンバイ</label>
                <div class="toggle-box">
                    <label class="toggle-label" for="is_visible">
						<input type="hidden" name="is_visible" value="0">
                        <input type="checkbox" id="is_visible" name="is_visible" value="1" {{ old('is_visible', $video->is_visible) ? 'checked' : '' }}>
                    </label>
                </div>
            </div>
			<div class="form-note-box">
				<p>※ ONで上部「 公開する動画 」が下部「 連続再生する他の動画 」で選択可能になります。</p>
				<p>※ OFFだと下部「 連続再生する他の動画 」で選択設定に表示されません。</p>
			</div>
            @error('is_visible')
                <span class="invalid-feedback d-block" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

		@php
			$next_video_fields = [
				'next_video_id1' => 'nextVideo1',
				'next_video_id2' => 'nextVideo2',
				'next_video_id3' => 'nextVideo3',
			];
		@endphp

		{{-- 連続再生する他の動画 --}}
		<div class="d-block">
			<div class="form-group">
				<label>連続再生する他の動画</label>
				@foreach($next_video_fields as $field => $value)
					<x-adminlte-select name="{{ $field }}" fgroup-class="select-box">
						<option value="" selected>選択設定　‐順番{{ substr($value, -1) }}‐</option>
						{{-- @foreach($next_videos as $id => $title)
							<option value="{{ $id }}" {{ old($field, $video->{$field}) == $id ? 'selected' : '' }}>
								{{ $title }}
							</option>
						@endforeach --}}
						{{-- @foreach($next_videos as $item)
							<option value="{{ $item->id }}" {{ old($field, $video->{$field}) == $item->id ? 'selected' : '' }}>
								{{ $item->title }}
								@if(!empty($item->btn_title))
									- {{ $item->btn_title }}
								@endif
							</option>
						@endforeach --}}
						@foreach($next_videos as $item)
							<option value="{{ $item->id }}" {{ old($field, $video->{$field}) == $item->id ? 'selected' : '' }}>
								{{ sprintf('%04d', $item->id) }}　{{ $item->btn_title }}　{{ $item->expired_at ? \Carbon\Carbon::parse($item->expired_at)->format('Y-m-d H:i') : '---' }}
							</option>
						@endforeach
					</x-adminlte-select>
					@if(!empty($video->{$field}))
						<p class="setting-log">{{ sprintf('%04d', $video->{$value}->id) }}　{{ $video->{$value}->btn_title }}　{{ $video->{$value}->expired_at ? \Carbon\Carbon::parse($video->{$value}->expired_at)->format('Y-m-d H:i') : '---' }}</p>
					@endif
				@endforeach
			</div>
			<div class="form-note-box">
				<p>※ 選択設定の順番は、上から順にHP側で連続再生される順番です。</p>
				<p>※ 事前に選択設定する動画の内容と「 管理No, 」をチェックし、間違えないように選択設定してください。</p>
				<p>※ 選択設定する動画の「 スタンバイ 」がOFFだと選択設定に表示されません。</p>
				<p>※ 選択設定する動画の「 公開終了日時 」が既に公開終了（ 期間満了 ）の場合、選択設定に表示されません。</p>
				<p>※ 選択設定した動画の「 公開終了日時 」が公開終了（ 期間満了 ）の場合、HP側で表示されません。</p>
			</div>
		</div>

		{{-- メモ１ --}}
		<div class="d-block">
			<x-adminlte-textarea name="script" label="メモ１【 動画内のセリフなど 】" placeholder="動画内のセリフなどを入力してください。" rows="7">{{ old('script', $video->script) }}</x-adminlte-textarea>
		</div>

		{{-- メモ２ --}}
		<div class="d-block">
			<x-adminlte-textarea name="memo" label="メモ２【 管理用の備考 】" placeholder="自由に入力してください。" rows="7">{{ old('memo', $video->memo) }}</x-adminlte-textarea>
		</div>


		{{-- 更新ボタン --}}
		<x-adminlte-button label="更新する" class="register-btn" type="submit"/>
	</form>
@stop

@section('js')
	@vite('resources/js/admin/video.js')
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.30.1/moment.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.30.1/locale/ja.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/tempusdominus-bootstrap-4/5.39.0/js/tempusdominus-bootstrap-4.min.js"></script>
	<script>
		moment.locale('ja');

		const selects = $('#next_video_id1, #next_video_id2, #next_video_id3');
		function updateColor(select) {
			if (select.selectedIndex === 0) {
				$(select).css('color', '#888');
			} else {
				$(select).css('color', '#495057');
			}
		};
		selects.each(function() {
			updateColor(this);
		});
		selects.on('change', function() {
			updateColor(this);
		});
	</script>
@endsection