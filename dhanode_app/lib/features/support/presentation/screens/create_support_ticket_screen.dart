import 'dart:io';

import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:go_router/go_router.dart';
import 'package:image_picker/image_picker.dart';
import 'package:uuid/uuid.dart';
import '../../../../core/network/api_client.dart';

class CreateSupportTicketScreen extends StatefulWidget {
  const CreateSupportTicketScreen(
      {super.key, this.pickScreenshots, this.pickVideo});
  final Future<List<XFile>> Function()? pickScreenshots;
  final Future<XFile?> Function()? pickVideo;

  @override
  State<CreateSupportTicketScreen> createState() =>
      _CreateSupportTicketScreenState();
}

class _CreateSupportTicketScreenState extends State<CreateSupportTicketScreen> {
  final _form = GlobalKey<FormState>();
  final _subject = TextEditingController();
  final _description = TextEditingController();
  final _images = <XFile>[];
  XFile? _video;
  String _category = 'Technical Issue';
  String _priority = 'medium';
  String? _requestKey;
  String? _error;
  Map<String, dynamic>? _submitted;
  bool _busy = false;
  bool _picking = false;
  static const _blue = Color(0xFF0D6EFD);

  @override
  void dispose() {
    _subject.dispose();
    _description.dispose();
    super.dispose();
  }

  void _edited() {
    _requestKey = null;
  }

  Future<void> _pickImages() async {
    setState(() {
      _picking = true;
      _error = null;
    });
    try {
      final files = await (widget.pickScreenshots?.call() ??
          ImagePicker().pickMultiImage());
      if (!mounted) return;
      final unique = files
          .where((f) => !_images.any((old) => old.path == f.path))
          .toList();
      if (_images.length + unique.length > 5) {
        throw Exception(
            'Attach up to 5 screenshots. Remove one before adding more.');
      }
      for (final file in unique) {
        if (!['jpg', 'jpeg', 'png', 'webp']
            .contains(file.name.split('.').last.toLowerCase())) {
          throw Exception('Choose JPG, PNG or WebP screenshots.');
        }
        if (await file.length() > 10 * 1024 * 1024) {
          throw Exception('Each screenshot must be 10 MB or smaller.');
        }
      }
      if (mounted) {
        setState(() {
          _images.addAll(unique);
          _edited();
        });
      }
    } catch (error) {
      if (mounted) {
        setState(
            () => _error = error.toString().replaceFirst('Exception: ', ''));
      }
    } finally {
      if (mounted) setState(() => _picking = false);
    }
  }

  Future<void> _pickClip() async {
    setState(() {
      _picking = true;
      _error = null;
    });
    try {
      final file = await (widget.pickVideo?.call() ??
          ImagePicker().pickVideo(source: ImageSource.gallery));
      if (file == null) return;
      if (!['mp4', 'mov', 'webm']
          .contains(file.name.split('.').last.toLowerCase())) {
        throw Exception('Choose an MP4, MOV or WebM video.');
      }
      if (await file.length() > 50 * 1024 * 1024) {
        throw Exception('The video must be 50 MB or smaller.');
      }
      if (mounted) {
        setState(() {
          _video = file;
          _edited();
        });
      }
    } catch (error) {
      if (mounted) {
        setState(
            () => _error = error.toString().replaceFirst('Exception: ', ''));
      }
    } finally {
      if (mounted) setState(() => _picking = false);
    }
  }

  Future<void> _submit() async {
    FocusManager.instance.primaryFocus?.unfocus();
    if (_busy || _picking || !_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    _requestKey ??= const Uuid().v4();
    try {
      final form = FormData.fromMap({
        'category': _category,
        'subject': _subject.text.trim(),
        'description': _description.text.trim(),
        'priority': _priority,
      });
      for (final file in [..._images, if (_video != null) _video!]) {
        form.files.add(MapEntry('attachments[]',
            await MultipartFile.fromFile(file.path, filename: file.name)));
      }
      final result = await ApiClient().request<Map<String, dynamic>>(
        path: '/support-tickets',
        method: 'POST',
        data: form,
        options: Options(
            contentType: 'multipart/form-data',
            sendTimeout: const Duration(minutes: 3),
            receiveTimeout: const Duration(minutes: 3),
            headers: {'Idempotency-Key': _requestKey}),
        fromJson: (json) => Map<String, dynamic>.from(json as Map),
      );
      if (result.data == null || result.data!['ticket_number'] == null) {
        throw Exception('Ticket confirmation was not received. Please retry.');
      }
      if (mounted) setState(() => _submitted = result.data);
    } catch (error) {
      if (mounted) {
        setState(
            () => _error = error.toString().replaceFirst('Exception: ', ''));
      }
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  InputDecoration _decoration(String label, {String? hint}) => InputDecoration(
        labelText: label,
        hintText: hint,
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
        enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: Color(0xFFCBD5E1))),
      );

  @override
  Widget build(BuildContext context) => Scaffold(
        backgroundColor: const Color(0xFFF8FAFC),
        appBar: AppBar(
            backgroundColor: const Color(0xFF0A1B39),
            foregroundColor: Colors.white,
            title: const Text('Create Support Ticket',
                style: TextStyle(fontWeight: FontWeight.w800, fontSize: 18))),
        body: SafeArea(
            child: SingleChildScrollView(
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          padding: const EdgeInsets.all(20),
          child: _submitted != null
              ? _confirmation()
              : Form(
                  key: _form,
                  child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        DropdownButtonFormField<String>(
                          initialValue: _category,
                          isExpanded: true,
                          decoration: _decoration('Category'),
                          items: [
                            'Technical Issue',
                            'Billing & Credits',
                            'Account & Access',
                            'Feature Request',
                            'Other'
                          ]
                              .map((value) => DropdownMenuItem(
                                  value: value, child: Text(value)))
                              .toList(),
                          onChanged: _busy
                              ? null
                              : (value) => setState(() {
                                    _category = value!;
                                    _edited();
                                  }),
                        ),
                        const SizedBox(height: 20),
                        TextFormField(
                          key: const ValueKey('ticket-subject'),
                          controller: _subject,
                          enabled: !_busy,
                          maxLength: 200,
                          style: const TextStyle(color: Colors.black),
                          decoration:
                              _decoration('Subject', hint: 'Add a subject')
                                  .copyWith(counterText: ''),
                          textInputAction: TextInputAction.next,
                          onChanged: (_) => _edited(),
                          onTapOutside: (_) =>
                              FocusManager.instance.primaryFocus?.unfocus(),
                          validator: (value) =>
                              value == null || value.trim().isEmpty
                                  ? 'Add a subject.'
                                  : null,
                        ),
                        const SizedBox(height: 20),
                        TextFormField(
                          key: const ValueKey('ticket-description'),
                          controller: _description,
                          enabled: !_busy,
                          minLines: 4,
                          maxLines: 7,
                          maxLength: 10000,
                          style: const TextStyle(color: Colors.black),
                          decoration: _decoration('Description')
                              .copyWith(counterText: ''),
                          onChanged: (_) => _edited(),
                          onTapOutside: (_) =>
                              FocusManager.instance.primaryFocus?.unfocus(),
                          validator: (value) =>
                              value == null || value.trim().isEmpty
                                  ? 'Describe the issue.'
                                  : null,
                        ),
                        const SizedBox(height: 20),
                        const Text('Priority',
                            style: TextStyle(fontWeight: FontWeight.w700)),
                        const SizedBox(height: 8),
                        Wrap(
                            spacing: 8,
                            runSpacing: 6,
                            children: ['low', 'medium', 'high', 'urgent']
                                .map((value) => ChoiceChip(
                                      label: Text(
                                          '${value[0].toUpperCase()}${value.substring(1)}'),
                                      selected: _priority == value,
                                      selectedColor: _blue,
                                      labelStyle: TextStyle(
                                          color: _priority == value
                                              ? Colors.white
                                              : Colors.black),
                                      onSelected: _busy
                                          ? null
                                          : (_) => setState(() {
                                                _priority = value;
                                                _edited();
                                              }),
                                    ))
                                .toList()),
                        const SizedBox(height: 20),
                        Container(
                          padding: const EdgeInsets.all(16),
                          decoration: BoxDecoration(
                              color: Colors.white,
                              borderRadius: BorderRadius.circular(16),
                              border:
                                  Border.all(color: const Color(0xFFDBEAFE))),
                          child: Column(
                              crossAxisAlignment: CrossAxisAlignment.stretch,
                              children: [
                                const Text('Screenshots & video (optional)',
                                    style:
                                        TextStyle(fontWeight: FontWeight.w700)),
                                const SizedBox(height: 6),
                                const Text(
                                    'Up to 5 screenshots (10 MB each) and 1 video (50 MB).',
                                    style: TextStyle(
                                        color: Color(0xFF64748B),
                                        fontSize: 12)),
                                const SizedBox(height: 12),
                                Wrap(spacing: 8, runSpacing: 8, children: [
                                  OutlinedButton.icon(
                                      onPressed: _busy ||
                                              _picking ||
                                              _images.length >= 5
                                          ? null
                                          : _pickImages,
                                      icon: const Icon(
                                          Icons.add_photo_alternate_outlined),
                                      label: Text(
                                          'Screenshots (${_images.length}/5)')),
                                  OutlinedButton.icon(
                                      onPressed:
                                          _busy || _picking ? null : _pickClip,
                                      icon: const Icon(
                                          Icons.video_library_outlined),
                                      label: Text(_video == null
                                          ? 'Add video'
                                          : 'Change video')),
                                ]),
                                if (_picking)
                                  const Padding(
                                      padding: EdgeInsets.all(8),
                                      child: LinearProgressIndicator()),
                                if (_images.isNotEmpty)
                                  Padding(
                                      padding: const EdgeInsets.only(top: 12),
                                      child: Wrap(
                                          spacing: 8,
                                          runSpacing: 8,
                                          children: _images
                                              .asMap()
                                              .entries
                                              .map((entry) => SizedBox(
                                                  width: 86,
                                                  height: 96,
                                                  child: Stack(children: [
                                                    ClipRRect(
                                                        borderRadius:
                                                            BorderRadius
                                                                .circular(10),
                                                        child: Image.file(
                                                            File(entry
                                                                .value.path),
                                                            width: 86,
                                                            height: 96,
                                                            fit: BoxFit.cover,
                                                            errorBuilder: (_,
                                                                    __, ___) =>
                                                                const Center(
                                                                    child: Icon(
                                                                        Icons
                                                                            .image_outlined)))),
                                                    Positioned(
                                                        top: 0,
                                                        right: 0,
                                                        child: IconButton
                                                            .filledTonal(
                                                                tooltip:
                                                                    'Remove screenshot ${entry.key + 1}',
                                                                onPressed: _busy
                                                                    ? null
                                                                    : () =>
                                                                        setState(
                                                                            () {
                                                                          _images
                                                                              .removeAt(entry.key);
                                                                          _edited();
                                                                        }),
                                                                icon: const Icon(
                                                                    Icons.close,
                                                                    size: 16))),
                                                  ])))
                                              .toList())),
                                if (_video != null)
                                  ListTile(
                                      contentPadding: EdgeInsets.zero,
                                      leading: const Icon(Icons.movie_outlined,
                                          color: _blue),
                                      title: Text(_video!.name,
                                          maxLines: 2,
                                          overflow: TextOverflow.ellipsis),
                                      trailing: IconButton(
                                          tooltip: 'Remove video',
                                          onPressed: _busy
                                              ? null
                                              : () => setState(() {
                                                    _video = null;
                                                    _edited();
                                                  }),
                                          icon: const Icon(Icons.close))),
                              ]),
                        ),
                        const SizedBox(height: 20),
                        if (_error != null)
                          Padding(
                              padding: const EdgeInsets.only(bottom: 16),
                              child: Text(_error!,
                                  key: const ValueKey('ticket-error'),
                                  style: const TextStyle(
                                      color: Color(0xFFB91C1C)))),
                        FilledButton.icon(
                          onPressed: _busy || _picking ? null : _submit,
                          style: FilledButton.styleFrom(
                              backgroundColor: _blue,
                              minimumSize: const Size.fromHeight(54)),
                          icon: _busy
                              ? const SizedBox.square(
                                  dimension: 18,
                                  child:
                                      CircularProgressIndicator(strokeWidth: 2))
                              : const Icon(Icons.send_rounded),
                          label: Text(
                              _busy ? 'Submitting ticket…' : 'Submit Ticket'),
                        ),
                      ]),
                ),
        )),
      );

  Widget _confirmation() =>
      Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        const Icon(Icons.check_circle_rounded,
            color: Color(0xFF16A34A), size: 64),
        const SizedBox(height: 16),
        const Text('Ticket submitted',
            textAlign: TextAlign.center,
            style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
        const SizedBox(height: 12),
        SelectableText('${_submitted!['ticket_number']}',
            textAlign: TextAlign.center),
        const SizedBox(height: 24),
        Text('${_submitted!['subject']}',
            style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        Text('${_submitted!['description']}'),
        const SizedBox(height: 16),
        Text(
            '${(_submitted!['attachments'] as List? ?? []).length} attachments saved with your ticket.'),
        const SizedBox(height: 24),
        FilledButton(
            onPressed: () => context.pushReplacement(
                '/support/tickets/${Uri.encodeComponent('${_submitted!['public_id']}')}'),
            child: const Text('Open ticket')),
        const SizedBox(height: 8),
        OutlinedButton(
            onPressed: () {
              setState(() {
                _submitted = null;
                _images.clear();
                _video = null;
                _subject.clear();
                _description.clear();
                _requestKey = null;
                _error = null;
              });
            },
            child: const Text('Create another ticket')),
      ]);
}
