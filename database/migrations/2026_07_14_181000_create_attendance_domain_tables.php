<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->time('start_time'); $table->time('end_time'); $table->unsignedInteger('grace_minutes')->default(0); $table->json('working_days'); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('status')->default('active'); $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('designations', function (Blueprint $table) {
            $table->id(); $table->foreignId('department_id')->constrained()->cascadeOnDelete(); $table->string('title'); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('employee_code')->unique(); $table->foreignId('department_id')->constrained(); $table->foreignId('designation_id')->constrained(); $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete(); $table->string('phone')->nullable(); $table->date('joining_date'); $table->enum('status', ['active','inactive','terminated'])->default('active'); $table->string('profile_photo')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('attendances', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); $table->date('date'); $table->time('check_in')->nullable(); $table->time('check_out')->nullable(); $table->enum('status', ['present','absent','late','half_day','on_leave'])->default('present'); $table->unsignedInteger('late_minutes')->default(0); $table->unsignedInteger('early_leave_minutes')->default(0); $table->enum('source', ['manual','biometric','web'])->default('manual'); $table->text('remarks')->nullable(); $table->timestamps(); $table->softDeletes(); $table->unique(['employee_id','date']);
        });
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->unsignedInteger('days_allowed_per_year')->default(0); $table->boolean('is_paid')->default(true); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); $table->foreignId('leave_type_id')->constrained()->cascadeOnDelete(); $table->date('from_date'); $table->date('to_date'); $table->decimal('total_days', 5, 2); $table->text('reason'); $table->enum('status', ['pending','approved','rejected'])->default('pending'); $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('approved_at')->nullable(); $table->string('document_path')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('permission_requests', function (Blueprint $table) {
            $table->id(); $table->foreignId('employee_id')->constrained()->cascadeOnDelete(); $table->date('date'); $table->time('from_time'); $table->time('to_time'); $table->text('reason'); $table->enum('status', ['pending','approved','rejected'])->default('pending'); $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('approved_at')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('holidays', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->date('date')->unique(); $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('holidays'); Schema::dropIfExists('permission_requests'); Schema::dropIfExists('leave_requests'); Schema::dropIfExists('leave_types'); Schema::dropIfExists('attendances'); Schema::dropIfExists('employees'); Schema::dropIfExists('designations'); Schema::dropIfExists('departments'); Schema::dropIfExists('shifts');
    }
};