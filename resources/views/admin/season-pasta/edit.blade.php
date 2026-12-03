@extends('adminlte::page')

@section('title', '季節のつけかけ管理｜編集')

@section('css')
    <link rel="stylesheet" href="{{ asset('css/adminlte/season-pasta.css') }}">
    <link rel="stylesheet" href="https://unpkg.com/@vuepic/vue-datepicker@11.0.3/dist/main.css">
@stop

@section('content_header')
    <div class="tit-box edit-page" style="position: relative;">
        <h1>季節のつけかけ管理<span>｜</span>編集</h1>
        <div class="date-box">
            <p class="created-at">新規作成日時：{{ $season_pasta->created_at->format('Y-m-d H:i') }}</p>
            <p class="updated-at">更新日時：{{ $season_pasta->updated_at->format('Y-m-d H:i') }}</p>
        </div>
        <a href="{{ route('admin.season-pasta.index') }}" class="back-btn">
            <p>一覧に戻る</p>
        </a>
    </div>
@stop

@section('content')
    <div id="app" data-season-pasta='@json($season_pasta)'>
        <form enctype="multipart/form-data" @submit.prevent="submitForm">
            {{-- 表示 --}}
            <div class="d-block">
                <div class="form-group">
                    <label>表示</label>
                    <div class="toggle-box">
                        <label class="toggle-label" for="is_visible">
                            <input type="hidden" name="is_visible" value="0">
                            <input type="checkbox" id="is_visible" name="is_visible" v-model="isVisible" value="1" :true-value="1" :false-value="0">
                        </label>
                    </div>
                </div>
                <div class="form-note-box">
                    <p>※ ONの場合、HP側に表示されます。</p>
                    <p>※ OFFの場合、HP側に表示されません。</p>
                </div>
                @error('is_visible')
                    <span class="invalid-feedback d-block" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>

            @php
                $periods = [
                    '1-2'   => '1月,2月',
                    '3-4'   => '3月,4月',
                    '5-6'   => '5月,6月',
                    '7-8'   => '7月,8月',
                    '9-10'  => '9月,10月',
                    '11-12' => '11月,12月',
                ];
            @endphp
            {{-- 対象月 --}}
            <div class="d-block">
                <div class="form-group">
                    <label class="required">対象月</label>
                    <div class="radio-box">
                        @foreach($periods as $value => $label)
                            <div class="radio-ele">
                                <input type="radio" id="period_{{ $loop->iteration }}" name="period" v-model="period" value="{{ $value }}" {{ old('period') == $value ? 'checked' : '' }}>
                                <label for="period_{{ $loop->iteration }}">
                                    {{ $label }}
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="form-note-box">
                    <p>※ 対象月を選択すると背景画像などのプリセットが設定されます。必ず詳細はプレビュー画面でご確認ください。</p>
                    <p>※ 対象月と下部「 公開期間 」は、必ず一致させる必要があります。</p>
                </div>
                <p v-if="getErrorMessage('period')" class="invalid-feedback d-block">
                    @{{ getErrorMessage('period') }}
                </p>
            </div>

            {{-- 公開期間 --}}
            <div class="d-block period-box">
                <div class="form-group">
                    <label for="reservation_at" class="required">公開期間</label>
                    <div class="input-group d-block" :class="{'is-invalid': getErrorMessage('reservation_at')}">
                        <vue-date-picker v-model="reservationAt" model-type="yyyy-MM-dd HH:mm" format="yyyy-MM-dd HH:mm" placeholder="公開日時" :enable-time-picker="true" :is-24="true" :enable-seconds="false" :start-time="reservationStartTime" locale="ja" auto-apply/>
                    </div>
                </div>
                <div class="wavy-line">～</div>
                <div class="form-group">
                    <label for="expired_at">公開期間</label>
                    <div class="input-group d-block" :class="{'is-invalid': getErrorMessage('expired_at')}">
                        <vue-date-picker v-model="expiredAt" model-type="yyyy-MM-dd HH:mm" format="yyyy-MM-dd HH:mm" placeholder="公開終了日時" :enable-time-picker="true" :is-24="true" :enable-seconds="false" :start-time="expiredStartTime" locale="ja" auto-apply/>
                    </div>
                </div>
                <div class="form-note-box">
                    <p>※ 公開日時の初期値は「 00:00 」です。変更する場合は手動で任意の日時に設定してください。</p>
                    <p>※ 公開終了日時の初期値は「 23:59 」です。変更する場合は手動で任意の日時に設定してください。</p>
                    <p>※ 時間の秒数設定はありませんが、設定した時間（ 分 ）の「 00秒 」時点で公開または終了となります。</p>
                    <p>※ 「 公開日時 」になるとHP側で表示され、「 公開終了日時 」になるとHP側で表示されません。</p>
                </div>
                <p v-if="getErrorMessage('reservation_at')" class="invalid-feedback d-block">
                    @{{ getErrorMessage('reservation_at') }}
                </p>
                <p v-if="getErrorMessage('expired_at')" class="invalid-feedback d-block">
                    @{{ getErrorMessage('expired_at') }}
                </p>
            </div>

            {{-- 公開する画像 --}}
            @php
                $initialThumbUrl = asset('image/season-pasta/' . $season_pasta->dish) . '?v=' . time();
            @endphp
            <input type="hidden" name="dish_existing" value="{{ $season_pasta->dish }}">
            <input type="hidden" name="delete_dish" value="0">
            <div id="dish" class="d-block">
                <div class="form-group">
                    <label class="required">公開する画像</label>
                    <div class="file-upload-box">
                        <label class="file-upload-label">
                            <img v-if="!dishPreview" class="add-icon" src="{{ asset('image/adminlte/season-pasta/plus-icon.svg') }}" alt="">
                            <img v-else class="preview-image" :src="dishPreview">
                            <input type="file" name="dish" accept="image/png,image/webp" @change="handleDish">
                        </label>
                        <img v-if="dishPreview" class="preview-close-btn" src="{{ asset('image/adminlte/season-pasta/preview-close-btn.svg') }}" alt="" @click="resetPreview">
                    </div>
                </div>
                <div class="form-note-box">
                    <p>※ 画像のファイル形式は「 PNG（ .png ）」推奨。</p>
                    <p>※ 画像のファイルサイズは「 3MB以下 」推奨。</p>
                    <p>※ 以下、画像の制作推奨値。<br>　・アスペクト比　5：4<br>　・フレーム幅　　800px<br>　・フレーム高　　640px<br>　・解像度　　　　72dpi</p>
                </div>
                <p v-if="getErrorMessage('dish')" class="invalid-feedback d-block">
                    @{{ getErrorMessage('dish') }}
                </p>
            </div>

            <div class="d-block readonly">
                <x-adminlte-input id="filename_display" name="filename_display" label="ファイル名" value="{{ old('filename', $season_pasta->filename) }}" readonly/>
                <input type="hidden" name="filename" v-model="filename">
                <div class="form-note-box">
                    <p>※ 画像ファイルをアップロードした時点でローカル側で設定していた画像のファイル名が自動反映されます。</p>
                    <p>※ 自動反映されたファイル名は、画像ファイルをアップロードした後に変更することはできません。</p>
                </div>
            </div>

            <div class="d-block readonly">
                <x-adminlte-input id="next_id_display" name="next_id_display" label="管理No," value="{{ sprintf('%04d', $season_pasta->id) }}" readonly/>
                <div class="form-note-box">
                    <p>※ 画像ファイルをアップロードした時点でサーバ側に自動登録される管理No,（ 通番 ）です。</p>
                    <p>※ 自動登録された管理No,は、画像ファイルをアップロードした後に変更することはできません。</p>
                </div>
            </div>

            {{-- 旬の食材 --}}
            <div class="d-block ingredient-box">
                <div class="form-group">
                    <label class="required">旬の食材</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="ingredient1" v-model="ingredient1" :class="{'is-invalid': getErrorMessage('ingredient1')}" placeholder="食材A">
                    </div>
                </div>
                <div class="form-group">
                    <label class="required">旬の食材</label>
                    <div class="input-group">
                        <input type="text" class="form-control" name="ingredient2" v-model="ingredient2" :class="{'is-invalid': getErrorMessage('ingredient2')}" placeholder="食材B">
                    </div>
                </div>
                <div class="form-note-box">
                    <p>※ 食材Aと食材Bの並び順は、メニュー表と紹介動画と同じ設定にしてください。</p>
                </div>
                <p v-if="getErrorMessage('ingredient1')" class="invalid-feedback d-block">
                    @{{ getErrorMessage('ingredient1') }}
                </p>
                <p v-if="getErrorMessage('ingredient2')" class="invalid-feedback d-block">
                    @{{ getErrorMessage('ingredient2') }}
                </p>
            </div>

            {{-- PRコメント --}}
            <div class="d-block">
                <div class="form-group">
                    <label>PRコメント</label>
                    <div class="input-group">
                        <textarea class="form-control" name="comment" v-model="comment" :class="{'is-invalid': getErrorMessage('comment')}" placeholder="“季節のつけかけパスタ”の味や体感に関するコメントを入力してください。" rows="4"></textarea>
                    </div>
                </div>
                <div class="form-note-box">
                    <p>※ 味を含めた「 体験 」がイメージできるコメントを入力してください。</p>
                    <p>※ 1行25文字以内で改行してください。</p>
                    <p>※ 3行推奨。</p>
                </div>
                <p v-if="getErrorMessage('comment')" class="invalid-feedback d-block">
                    @{{ getErrorMessage('comment') }}
                </p>
            </div>

            {{-- 更新ボタン --}}
            <x-adminlte-button label="更新する" class="register-btn" type="submit"/>

            <div class="toggle-btn-box" @click="isClose = !isClose">
                <p v-show="!isClose">»</p>
                <p v-show="isClose">«</p>
            </div>
            <div class="scale-box" :class="{ 'is-close': isClose }">
                <input type="range" class="scale-slider" v-model.number="scale" min="0.3" max="0.8" step="0.01">
            </div>
            <div id="frame" :class="{ 'is-close': isClose }" :style="{ transform: `scale(${scale})` }">
                <div id="season" :style="period ? { backgroundImage: `url('{{ asset('image/adminlte/season-pasta/season-bg') }}_${period}.webp')` } : {}">
                    <div class="content-box">
                        <div class="main-box">
                            <div class="left-box">
                                <img class="pasta-line" src="{{ asset('image/season/pasta-line.svg') }}" alt="">
                                <img class="board" src="{{ asset('image/season/board.svg') }}" alt="">
                                <div class="illust-box">
                                    <img class="plate-icon" src="{{ asset('image/season/plate-icon.svg') }}" alt="">
                                    <img class="en-msg" src="{{ asset('image/season/en-msg.svg') }}" alt="">
                                </div>
                                <div class="label-box">
                                    <img class="two-month" :src="`{{ asset('image/season/period') }}${period}.svg`" alt="">
                                </div>
                                <img class="label-bg" src="{{ asset('image/season/label-bg.webp') }}" alt="">
                            </div>
                            <div class="right-box">
                                <div class="img-box">
                                    <img v-if="dishPreview" class="dish" :src="dishPreview" alt="">
                                </div>
                            </div>
                            <img class="jp-msg" src="{{ asset('image/season/jp-msg.svg') }}" alt="">
                        </div>
                        <div class="desc-box">
                            <h2 class="ingredient">旬の食材　：　「 @{{ ingredient1 || 'ーーー' }} 」「 @{{ ingredient2 || 'ーーー' }} 」</h2>
                            <p v-if="comment" class="comment">@{{ comment }}</p>
                            <div class="info-admin-box">
                                <div class="tit-box">
                                    <div class="period-box">
                                        <p>@{{ period ? period.replace('-', '月,') + '月' : 'ー月, ーー月' }}限定</p>
                                    </div>
                                    <h2 class="menu-tit">季節のつけかけパスタ</h2>
                                </div>
                                <div class="price-box">
                                    <div class="above-box">
                                        <p class="size">レギュラー</p>
                                        <p class="unit">300g</p>
                                    </div>
                                    <div class="below-box">
                                        <p class="price">1,300</p>
                                        <p class="yen">円</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
            <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
            <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
            <script src="https://unpkg.com/@vuepic/vue-datepicker@11.0.3/dist/vue-datepicker.iife.js"></script>
            <script>
                const { createApp, ref, computed } = Vue;
                createApp({
                    components: {
                        VueDatePicker: window.VueDatePicker
                    },
                    setup() {

                        // ===== CSRF =====
                        axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;

                        const seasonPasta = JSON.parse(
                            document.getElementById('app').dataset.seasonPasta
                        );

                        const isVisible = ref(@json(old('is_visible', $season_pasta->is_visible)));
                        const period = ref(@json(old('period', $season_pasta->period)));
                        const reservationAt = ref(@json(old('reservation_at', $season_pasta->reservation_at->format('Y-m-d H:i'))));
                        const expiredAt = ref(@json(old('expired_at', $season_pasta->expired_at->format('Y-m-d H:i'))));
                        const initialThumbUrl = @json($initialThumbUrl);
                        const deleteDish = ref(false);
                        const dish = ref(null);
                        const dishPreview = ref(@json(old('dish_preview', $initialThumbUrl)));
                        const filename = ref(@json(old('filename', $season_pasta->filename)));
                        const ingredient1 = ref(@json(old('ingredient1', $season_pasta->ingredient1)));
                        const ingredient2 = ref(@json(old('ingredient2', $season_pasta->ingredient2)));
                        const comment = ref(@json(old('comment', $season_pasta->comment)));

                        const scale = ref(0.45);
                        const isClose = ref(false);
                        const loading = ref(false);
                        const errors = ref({});

                        // ===== 公開する画像 =====
                        const handleDish = (e) => {
                            const file = e.target.files[0];
                            if (file) {
                                dish.value = file;
                                deleteDish.value = false;
                                const nameWithoutExtension = file.name.substring(0, file.name.lastIndexOf('.'));
                                const displayInput = document.querySelector('#filename_display');
                                if (displayInput) displayInput.value = nameWithoutExtension;

                                const reader = new FileReader();
                                reader.onload = ev => dishPreview.value = ev.target.result;
                                reader.readAsDataURL(file);
                            }
                        };

                        const resetPreview = () => {
                            dish.value = null;
                            dishPreview.value = null;
                            deleteDish.value = true;
                            const input = document.querySelector('input[name="dish"]');
                            if (input) input.value = '';
                            const displayInput = document.querySelector('#filename_display');
                            if (displayInput) displayInput.value = '';
                        };


                        const reservationStartTime = {hours: 0,minutes: 0};
                        const expiredStartTime = {hours: 23,minutes: 59};


                        // ===== エラー取得 =====
                        const getErrorMessage = (field) => {
                            return errors.value[field] ? errors.value[field][0] : null;
                        };


                        // ===== 送信 =====
                        const submitForm = async () => {
                            if (loading.value) return;
                            loading.value = true;
                            errors.value = {};
                            const formData = new FormData();
                            formData.append('_method', 'PUT');
                            formData.append('is_visible', isVisible.value);
                            formData.append('period', period.value);
                            formData.append('reservation_at', reservationAt.value);
                            formData.append('expired_at', expiredAt.value);
                            if (dish.value) {
                                formData.append('dish', dish.value);
                                formData.append('filename', dish.value.name.substring(0, dish.value.name.lastIndexOf('.')));
                            }
                            formData.append('delete_dish', deleteDish.value ? '1' : '0');
                            if (!deleteDish.value) {
                                formData.append('dish_existing', document.querySelector('input[name="dish_existing"]').value);
                            }
                            formData.append('ingredient1', ingredient1.value);
                            formData.append('ingredient2', ingredient2.value);
                            formData.append('comment', comment.value ?? '');
                            for (const [key, value] of formData.entries()) {
                                console.log(key, value);
                            }
                            axios.post("{{ route('admin.season-pasta.update', $season_pasta) }}", formData, {headers: {Accept: 'application/json'}})
                                .then(response => {
                                    // 成功時
                                    if (response.data.success) {
                                        window.location.assign(response.data.redirect)
                                    }
                                })
                                .catch(error => {
                                    // 失敗時
                                    errors.value = error.response.data.errors;
                                })
                                .finally(() => {
                                    // 成功・失敗に関わらず実行
                                    loading.value = false;
                                });
                        };

                        return {
                            isVisible,
                            period,
                            reservationAt,
                            expiredAt,
                            dishPreview,
                            deleteDish,
                            filename,
                            ingredient1,
                            ingredient2,
                            comment,
                            scale,
                            isClose,
                            errors,
                            handleDish,
                            resetPreview,
                            reservationStartTime,
                            expiredStartTime,
                            getErrorMessage,
                            submitForm
                        };
                    }
                }).mount('#app');
            </script>
        </form>
    </div>
@stop

@section('js')
<!--     <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/locale/ja.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tempusdominus-bootstrap-4/5.39.0/js/tempusdominus-bootstrap-4.min.js"></script>
    <script>
        moment.locale('ja');
    </script> -->
@endsection