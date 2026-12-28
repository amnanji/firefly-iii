<input type="time" class="form-control" :id="'time_' + index"
       aria-label="{{ __('firefly.time') }}"
       :value="timePart(index)"
       @change="setTimePart"
       @blur="restoreTimePart"
       :data-index="index"
       @keyup.enter="save()"
       x-bind:disabled="true===transaction.date_disabled"
       x-bind:readonly="true===transaction.date_disabled">
