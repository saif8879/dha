import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:speech_to_text/speech_to_text.dart';

import '../../../../core/tenant/tenant_notifier.dart';
import '../../../../core/network/api_exceptions.dart';
import '../../../../core/widgets/dhanode_authenticated_header.dart';
import '../../data/guided_training_repository.dart';
import 'website_training_screen.dart';

class GuidedAiTrainingScreen extends ConsumerStatefulWidget {
  const GuidedAiTrainingScreen({super.key});

  @override
  ConsumerState<GuidedAiTrainingScreen> createState() =>
      _GuidedAiTrainingScreenState();
}

class _GuidedAiTrainingScreenState
    extends ConsumerState<GuidedAiTrainingScreen> {
  final _repository = GuidedTrainingRepository();
  final _answer = TextEditingController();
  final _additionalEditor = TextEditingController();
  final _scrollController = ScrollController();
  final _speech = SpeechToText();
  bool _listening = false;
  int _speechSession = 0;
  String? _branchId;
  String? _sessionId;
  List<Map<String, dynamic>> _questions = [];
  int _current = 0;
  bool _loading = true;
  bool _saving = false;
  int _loadVersion = 0;
  bool _nextPending = false;
  bool _canPublish = false;
  double _completion = 0;
  String? _error;
  String? _validationFeedback;
  final Map<String, String> _additionalDrafts = {};
  String get _savedAdditionalInformation {
    for (final question in _questions) {
      if (question['topic'] == 'additional_information' ||
          question['question'] == 'Additional information') {
        return (question['answer'] as Map?)?['answer_text']?.toString() ?? '';
      }
    }
    return '';
  }

  String get _additionalInformation =>
      _additionalDrafts[_sessionId] ?? _savedAdditionalInformation;

  void _showError(Object error) {
    if (error is LowCreditsException) {
      showDialog<void>(
          context: context,
          builder: (dialogContext) => AlertDialog(
                title: const Text('Low credits'),
                content:
                    const Text('You have low credits. Please add credits.'),
                actions: [
                  TextButton(
                      onPressed: () => Navigator.pop(dialogContext),
                      child: const Text('OK')),
                ],
              ));
      return;
    }
    ScaffoldMessenger.of(context)
        .showSnackBar(SnackBar(content: Text(error.toString())));
  }

  @override
  void initState() {
    super.initState();
    Future.microtask(_initialize);
  }

  @override
  void dispose() {
    _answer.dispose();
    _additionalEditor.dispose();
    _speechSession++;
    _speech.stop();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _initialize() async {
    if (ref.read(tenantProvider).availableBusinesses.isEmpty) {
      await ref.read(tenantProvider.notifier).fetchBusinesses();
    }
    final tenant = ref.read(tenantProvider);
    _branchId = tenant.activeBranch?.id;
    if (tenant.activeBusiness == null) {
      if (mounted) {
        setState(() {
          _loading = false;
          _error = null;
        });
      }
      return;
    }
    await _start();
  }

  Future<void> _selectBusiness(String businessId) async {
    final tenant = ref.read(tenantProvider);
    final business =
        tenant.availableBusinesses.firstWhere((item) => item.id == businessId);
    setState(() {
      _branchId = null;
      _sessionId = null;
      _questions = [];
      _current = 0;
      _completion = 0;
      _loading = true;
    });
    await ref.read(tenantProvider.notifier).selectBusiness(business);
    await _start();
  }

  Future<void> _selectBranch(String? branchId) async {
    setState(() {
      _branchId = branchId;
      _sessionId = null;
      _questions = [];
      _current = 0;
      _completion = 0;
    });
    final notifier = ref.read(tenantProvider.notifier);
    if (branchId == null) {
      await notifier.clearBranchSelection();
    } else {
      final branch = ref
          .read(tenantProvider)
          .availableBranches
          .firstWhere((item) => item.id == branchId);
      await notifier.selectBranch(branch);
    }
    await _start();
  }

  Future<void> _start({bool showLoader = true}) async {
    final loadVersion = ++_loadVersion;
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return;
    final languageCode = Localizations.localeOf(context).languageCode;
    setState(() {
      if (showLoader) _loading = true;
      _error = null;
    });
    try {
      final session = await _repository.start(business.id, branchId: _branchId);
      final sessionId = session['public_id']?.toString();
      if (sessionId == null) throw Exception('Training session unavailable.');
      final nextResult = await _repository.nextQuestion(business.id, sessionId,
          languageCode: languageCode);
      final questions = await _repository.questions(business.id, sessionId);
      final nextIndex = questions.indexWhere((item) {
        if (item['topic'] == 'additional_information') return false;
        final answer = Map<String, dynamic>.from(item['answer'] as Map? ?? {});
        return (answer['answer_text']?.toString().trim().isEmpty ?? true) &&
            answer['answer_json'] == null;
      });
      if (mounted && loadVersion == _loadVersion) {
        setState(() {
          _sessionId = sessionId;
          _questions = questions;
          _nextPending = false;
          _canPublish = nextResult['can_publish'] == true;
          _completion = ((nextResult['completion_percentage'] ??
                  session['completion_percentage'] ??
                  0) as num)
              .toDouble();
          _current = nextIndex < 0 ? questions.length : nextIndex;
          _loading = false;
        });
        WidgetsBinding.instance.addPostFrameCallback((_) => _scrollToBottom());
      }
    } catch (error) {
      if (mounted && loadVersion == _loadVersion) {
        setState(() {
          _loading = false;
          _error = error.toString();
        });
      }
    }
  }

  void _scrollToBottom() {
    if (!mounted || !_scrollController.hasClients) return;
    _scrollController.animateTo(_scrollController.position.maxScrollExtent,
        duration: const Duration(milliseconds: 250), curve: Curves.easeOut);
  }

  Future<void> _advance() async {
    final business = ref.read(tenantProvider).activeBusiness;
    final sessionId = _sessionId;
    if (business == null || sessionId == null) return;
    final next = await _repository.nextQuestion(business.id, sessionId);
    final questions = await _repository.questions(business.id, sessionId);
    if (!mounted ||
        _sessionId != sessionId ||
        ref.read(tenantProvider).activeBusiness?.id != business.id) {
      return;
    }
    setState(() {
      _questions = questions;
      _nextPending = false;
      final index = questions.indexWhere(
          (q) => q['topic'] != 'additional_information' && q['answer'] == null);
      _current = index < 0 ? questions.length : index;
      _canPublish = next['can_publish'] == true;
      _completion =
          ((next['completion_percentage'] ?? _completion) as num).toDouble();
    });
    WidgetsBinding.instance.addPostFrameCallback((_) => _scrollToBottom());
  }

  Future<void> _changeLanguage() async {
    if (_saving || _sessionId == null) return;
    final language = await showDialog<String>(
        context: context,
        builder: (ctx) =>
            SimpleDialog(title: const Text('Training language'), children: [
              for (final value in ['English', 'Hindi', 'Hinglish'])
                SimpleDialogOption(
                    onPressed: () => Navigator.pop(ctx, value),
                    child: Text(value)),
            ]));
    if (!mounted || language == null) return;
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null) return;
    setState(() => _saving = true);
    try {
      await _repository.language(business.id, _sessionId!, language);
      final questions = await _repository.questions(business.id, _sessionId!);
      if (mounted) setState(() => _questions = questions);
    } catch (error) {
      if (mounted) _showError(error);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _toggleListening() async {
    if (_listening) {
      _speechSession++;
      await _speech.stop();
      if (mounted) setState(() => _listening = false);
      return;
    }
    final session = ++_speechSession;
    try {
      final available = await _speech.initialize(
        onStatus: (status) {
          if (mounted) {
            setState(() => _listening = status == 'listening');
          }
        },
        onError: (error) {
          if (mounted) {
            setState(() => _listening = false);
            _showError(error.errorMsg);
          }
        },
      );
      if (!available) {
        if (mounted) {
          _showError('Microphone or speech recognition is unavailable.');
        }
        return;
      }
      if (!mounted) return;
      final existingText = _answer.text.trimRight();
      setState(() => _listening = true);
      await _speech.listen(
        listenOptions: SpeechListenOptions(partialResults: true),
        onResult: (result) {
          if (!mounted || session != _speechSession) return;
          final words = result.recognizedWords.trim();
          final text =
              [existingText, words].where((part) => part.isNotEmpty).join(' ');
          _answer.value = TextEditingValue(
            text: text,
            selection: TextSelection.collapsed(offset: text.length),
          );
          setState(() {
            if (result.finalResult) _listening = false;
          });
        },
      );
      if (mounted && session == _speechSession) {
        setState(() => _listening = _speech.isListening);
      }
    } catch (_) {
      if (mounted) {
        setState(() => _listening = false);
        _showError(
            'Speech recognition stopped. Your text is preserved. Please try again.');
      }
    }
  }

  Future<void> _send() async {
    if (_nextPending) {
      if (_saving) return;
      setState(() => _saving = true);
      try {
        await _advance();
      } catch (e) {
        if (mounted) _showError(e);
      } finally {
        if (mounted) setState(() => _saving = false);
      }
      return;
    }
    final business = ref.read(tenantProvider).activeBusiness;
    final value = _answer.text.trim();
    if (business == null || _sessionId == null || value.isEmpty || _saving) {
      return;
    }
    final question = _questions[_current];
    setState(() => _saving = true);
    try {
      _speechSession++;
      await _speech.cancel();
      if (!mounted) return;
      setState(() => _listening = false);
      final result = await _repository.answer(
          business.id, _sessionId!, question['id'] as int, value);
      if (result['accepted'] != true) {
        if (!mounted) return;
        if (result['conversation_only'] == true) _answer.clear();
        final feedback = result['feedback']?.toString() ??
            'Please provide an answer relevant to this question.';
        final retryQuestion = result['retry_question']?.toString();
        if (retryQuestion != null && retryQuestion.trim().isNotEmpty) {
          question['question'] = retryQuestion;
        }
        setState(() {
          _validationFeedback = feedback;
          _completion =
              ((result['completion_percentage'] ?? _completion) as num)
                  .toDouble();
        });
        WidgetsBinding.instance.addPostFrameCallback((_) => _scrollToBottom());
        return;
      }
      _answer.clear();
      _validationFeedback = null;
      if (mounted) {
        setState(() {
          question['answer'] = {'answer_text': value};
          _nextPending = true;
        });
      }
      await _advance();
    } catch (error) {
      if (mounted) {
        _showError(error);
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _skip() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null ||
        _sessionId == null ||
        _saving ||
        _questions[_current]['is_required'] == true) {
      return;
    }
    setState(() => _saving = true);
    try {
      await _repository.skip(
          business.id, _sessionId!, _questions[_current]['id'] as int);
      _answer.clear();
      await _advance();
    } catch (error) {
      if (mounted) {
        _showError(error);
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _attachTrainingDocument() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _saving) return;
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: const ['pdf', 'docx', 'txt', 'md', 'csv', 'json'],
    );
    final path = result?.files.single.path;
    if (path == null) return;
    setState(() => _saving = true);
    try {
      final source = await _repository.uploadDocument(
        business.id,
        path,
        branchId: _branchId,
      );
      if (mounted) {
        final chunks = ((source['documents'] as List?) ?? const [])
            .expand((document) =>
                ((document as Map)['chunks'] as List?) ?? const [])
            .length;
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(
          content: Text(
              'Document trained successfully ($chunks knowledge sections).'),
        ));
        await _start(showLoader: false);
      }
    } catch (error) {
      if (mounted) _showError(error);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  Future<void> _showHistory() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _sessionId == null) return;
    List<Map<String, dynamic>> questions;
    try {
      questions = await _repository.questions(business.id, _sessionId!);
    } catch (error) {
      if (mounted) _showError(error);
      return;
    }
    if (!mounted) return;
    await Navigator.of(context).push(MaterialPageRoute<void>(
      builder: (context) => _TrainingHistoryScreen(
        questions: questions,
        onSave: (questionId, answer) =>
            _repository.answer(business.id, _sessionId!, questionId, answer),
      ),
    ));
    await _start(showLoader: false);
  }

  Future<void> _addAdditionalInformation() async {
    final sessionId = _sessionId;
    if (sessionId == null || _saving) return;
    final controller = _additionalEditor;
    controller.text = _additionalInformation;
    final formKey = GlobalKey<FormState>();
    final value = await showDialog<String>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Add Additional Information'),
        content: SingleChildScrollView(
          child: Form(
              key: formKey,
              child: Column(mainAxisSize: MainAxisSize.min, children: [
                const Text(
                    'Add extra business details. They will be saved when you tap Complete Training.'),
                const SizedBox(height: 12),
                TextFormField(
                  controller: controller,
                  minLines: 4,
                  maxLines: 8,
                  maxLength: 20000,
                  decoration: const InputDecoration(
                      labelText: 'Additional information',
                      border: OutlineInputBorder()),
                  validator: (text) => (text?.trim().isEmpty ?? true)
                      ? 'Please enter some details.'
                      : null,
                ),
              ])),
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('Cancel')),
          FilledButton(
              onPressed: () {
                if (formKey.currentState!.validate()) {
                  Navigator.pop(dialogContext, controller.text.trim());
                }
              },
              child: const Text('Add Information')),
        ],
      ),
    );
    if (!mounted || value == null || _sessionId != sessionId) return;
    setState(() => _additionalDrafts[sessionId] = value);
    WidgetsBinding.instance.addPostFrameCallback((_) => _scrollToBottom());
  }

  Widget _additionalButton() => SizedBox(
        width: double.infinity,
        child: OutlinedButton.icon(
          onPressed: _saving ? null : _addAdditionalInformation,
          icon: const Icon(Icons.add_circle_outline),
          label: const Text('Add Additional Information'),
        ),
      );

  String get _additionalAcknowledgement {
    final text = _additionalInformation;
    if (text == _savedAdditionalInformation && text.isNotEmpty) {
      return 'Thank you! Your additional information is saved in this training and available in History.';
    }
    if (RegExp(r'[\u0900-\u097F]').hasMatch(text)) {
      return 'धन्यवाद! अतिरिक्त जानकारी तैयार है। Complete Training दबाने पर यह आपके व्यवसाय की जानकारी के साथ सेव हो जाएगी।';
    }
    if (RegExp(r'\b(hai|hain|hum|aap|ka|ki|ke|mein|mera|hamare)\b',
            caseSensitive: false)
        .hasMatch(text)) {
      return 'Shukriya! Extra details ready hain. Complete Training par ye aapke business ki knowledge ke saath save ho jayengi.';
    }
    return 'Thank you! Your additional details are ready. Tap Complete Training to save them with your business knowledge.';
  }

  Future<void> _publish() async {
    final business = ref.read(tenantProvider).activeBusiness;
    if (business == null || _sessionId == null || _saving) return;
    setState(() => _saving = true);
    try {
      await _repository.publish(business.id, _sessionId!,
          additionalInformation:
              _additionalInformation.isEmpty ? null : _additionalInformation);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(const SnackBar(
            content: Text('AI Training completed. AI Auto Reply is now ON.')));
        Navigator.of(context).pop();
      }
    } catch (error) {
      if (mounted) {
        _showError(error);
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final tenant = ref.watch(tenantProvider);
    final hasCurrent = _current < _questions.length;
    final currentOptional =
        hasCurrent && _questions[_current]['is_required'] != true;
    final mandatoryComplete = _canPublish;
    return Scaffold(
      appBar: DhanodeAuthenticatedHeader(
          title: 'AI Business Training',
          subtitle: 'Train AI with your business knowledge',
          actions: [
            PopupMenuButton<String>(
              tooltip: 'Training options',
              enabled: !_saving && !_loading,
              icon: const Icon(Icons.more_vert, color: Colors.white),
              onSelected: (value) async {
                if (value == 'language') {
                  await _changeLanguage();
                  return;
                }
                final business = ref.read(tenantProvider).activeBusiness;
                if (business == null) return;
                await Navigator.of(context).push(MaterialPageRoute(
                    builder: (_) => WebsiteTrainingScreen(
                        businessId: business.id, branchId: _branchId)));
                if (mounted) await _start(showLoader: false);
              },
              itemBuilder: (_) => const [
                PopupMenuItem(
                    value: 'website', child: Text('Train from website')),
                PopupMenuItem(
                    value: 'language', child: Text('Training language'))
              ],
            ),
            IconButton(
              tooltip: 'Training document',
              onPressed: _saving ? null : _attachTrainingDocument,
              icon: const Icon(Icons.attach_file, color: Colors.white),
            ),
            IconButton(
              tooltip: 'Question and answer history',
              onPressed: _saving ? null : _showHistory,
              icon: const Icon(Icons.history, color: Colors.white),
            ),
          ]),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : tenant.activeBusiness == null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(Icons.business_outlined,
                            size: 56, color: Color(0xFF2563EB)),
                        const SizedBox(height: 16),
                        const Text('Add a business to start AI Training',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                                fontSize: 20, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 8),
                        const Text(
                            'AI Training is stored separately for each business and optionally for each branch.',
                            textAlign: TextAlign.center),
                        const SizedBox(height: 20),
                        FilledButton.icon(
                          onPressed: () => context.push('/business/new'),
                          icon: const Icon(Icons.add_business),
                          label: const Text('Add Business'),
                        ),
                      ],
                    ),
                  ),
                )
              : Column(children: [
                  Padding(
                    padding: const EdgeInsets.all(12),
                    child: Row(
                      children: [
                        Expanded(
                          child: DropdownButtonFormField<String>(
                            isExpanded: true,
                            icon:
                                const Icon(Icons.keyboard_arrow_down, size: 20),
                            key: ValueKey(
                                (tenant.activeBusiness?.id, 'business')),
                            initialValue: tenant.activeBusiness?.id,
                            decoration: const InputDecoration(
                              labelText: 'Business *',
                              prefixIcon: Icon(Icons.business_outlined),
                              border: OutlineInputBorder(),
                            ),
                            items: tenant.availableBusinesses
                                .map((business) => DropdownMenuItem<String>(
                                      value: business.id,
                                      child: Text(business.name,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis),
                                    ))
                                .toList(),
                            onChanged: _saving
                                ? null
                                : (value) {
                                    if (value != null &&
                                        value != tenant.activeBusiness?.id) {
                                      _selectBusiness(value);
                                    }
                                  },
                          ),
                        ),
                        const SizedBox(width: 10),
                        Expanded(
                          child: DropdownButtonFormField<String?>(
                            isExpanded: true,
                            icon:
                                const Icon(Icons.keyboard_arrow_down, size: 20),
                            key: ValueKey(
                                (tenant.activeBusiness?.id, _branchId)),
                            initialValue: _branchId,
                            decoration: const InputDecoration(
                              labelText: 'Branch (optional)',
                              prefixIcon: Icon(Icons.account_tree_outlined),
                              border: OutlineInputBorder(),
                            ),
                            items: [
                              const DropdownMenuItem<String?>(
                                value: null,
                                child: Text('Business level',
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis),
                              ),
                              ...tenant.availableBranches
                                  .map((branch) => DropdownMenuItem<String?>(
                                        value: branch.id,
                                        child: Text(branch.name,
                                            maxLines: 1,
                                            overflow: TextOverflow.ellipsis),
                                      )),
                            ],
                            onChanged: _saving ? null : _selectBranch,
                          ),
                        ),
                      ],
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
                    child: Row(children: [
                      Expanded(
                        child: LinearProgressIndicator(
                          minHeight: 8,
                          borderRadius: BorderRadius.circular(8),
                          value: (_completion / 100).clamp(0, 1),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Text(
                          '${_completion.toStringAsFixed(_completion % 1 == 0 ? 0 : 1)}% trained',
                          style: const TextStyle(fontWeight: FontWeight.w700)),
                    ]),
                  ),
                  Expanded(
                    child: _error != null
                        ? Center(child: Text(_error!))
                        : ListView(
                            controller: _scrollController,
                            padding: const EdgeInsets.all(16),
                            children: [
                                const _Bubble(
                                    ai: true,
                                    text:
                                        'I will learn how your business works. Give factual, customer-safe answers; you can train the whole business or one branch.'),
                                for (var index = 0;
                                    index < _questions.length &&
                                        index < _current;
                                    index++)
                                  if (_questions[index]['topic'] !=
                                          'additional_information' &&
                                      _questions[index]['question'] !=
                                          'Additional information') ...[
                                    _Bubble(
                                        ai: true,
                                        text:
                                            '${_questions[index]['question']}'),
                                    _Bubble(
                                        ai: false,
                                        text: (() {
                                          final answer =
                                              Map<String, dynamic>.from(
                                                  _questions[index]['answer']
                                                          as Map? ??
                                                      {});
                                          return answer['answer_text']
                                                  ?.toString() ??
                                              (Map<String, dynamic>.from(
                                                          answer['answer_json']
                                                                  as Map? ??
                                                              {})['skipped'] ==
                                                      true
                                                  ? 'Skipped'
                                                  : '');
                                        })()),
                                  ],
                                if (hasCurrent)
                                  _Bubble(
                                      ai: true,
                                      text:
                                          '${_questions[_current]['category']}: ${_questions[_current]['question']}\n\n${_questions[_current]['help_text'] ?? ''}\n\n${_questions[_current]['is_required'] == true ? 'Mandatory question' : 'Optional question'}'),
                                if (_validationFeedback != null)
                                  _Bubble(ai: true, text: _validationFeedback!),
                                if (_additionalInformation.isNotEmpty) ...[
                                  _Bubble(
                                      ai: false, text: _additionalInformation),
                                  _Bubble(
                                      ai: true,
                                      text: _additionalAcknowledgement),
                                ],
                                if (!hasCurrent && mandatoryComplete)
                                  const _Bubble(
                                      ai: true,
                                      text:
                                          'Minimum required information is complete. Complete Training to activate this knowledge.'),
                              ]),
                  ),
                  if (mandatoryComplete)
                    Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 12),
                        child: _additionalButton()),
                  if (!hasCurrent && mandatoryComplete)
                    SafeArea(
                        child: Padding(
                            padding: const EdgeInsets.all(12),
                            child: SizedBox(
                                width: double.infinity,
                                child: FilledButton.icon(
                                    onPressed: _saving ? null : _publish,
                                    icon: const Icon(Icons.publish),
                                    label: const Text('Complete Training')))))
                  else
                    SafeArea(
                        child: Padding(
                            padding: const EdgeInsets.all(12),
                            child: Column(children: [
                              if (currentOptional)
                                Padding(
                                    padding: const EdgeInsets.only(bottom: 8),
                                    child: Row(children: [
                                      Expanded(
                                          child: OutlinedButton.icon(
                                              onPressed: _saving ? null : _skip,
                                              icon: const Icon(Icons.skip_next),
                                              label: const Text('Skip'))),
                                      const SizedBox(width: 8),
                                      if (mandatoryComplete)
                                        Expanded(
                                            child: FilledButton.icon(
                                                onPressed:
                                                    _saving ? null : _publish,
                                                icon: const Icon(
                                                    Icons.check_circle_outline),
                                                label: const Text(
                                                    'Complete Training'))),
                                    ])),
                              if (hasCurrent)
                                Row(children: [
                                  IconButton(
                                      tooltip: _listening
                                          ? 'Stop listening'
                                          : 'Speak answer',
                                      onPressed:
                                          _saving ? null : _toggleListening,
                                      icon: Icon(
                                          _listening
                                              ? Icons.mic
                                              : Icons.mic_none,
                                          color:
                                              _listening ? Colors.red : null)),
                                  Expanded(
                                      child: TextField(
                                          controller: _answer,
                                          enabled: !_saving && !_nextPending,
                                          minLines: 1,
                                          maxLines: 5,
                                          onSubmitted: (_) => _send(),
                                          decoration: InputDecoration(
                                              hintText: currentOptional
                                                  ? 'Optional answer…'
                                                  : 'Answer about your business…',
                                              border:
                                                  const OutlineInputBorder()))),
                                  const SizedBox(width: 8),
                                  IconButton.filled(
                                      tooltip: _nextPending
                                          ? 'Retry next question'
                                          : 'Send answer',
                                      onPressed: _saving ? null : _send,
                                      icon: _saving
                                          ? const SizedBox(
                                              width: 20,
                                              height: 20,
                                              child: CircularProgressIndicator(
                                                  strokeWidth: 2))
                                          : Icon(_nextPending
                                              ? Icons.refresh
                                              : Icons.send)),
                                ]),
                            ]))),
                ]),
    );
  }
}

class _Bubble extends StatelessWidget {
  final bool ai;
  final String text;
  const _Bubble({required this.ai, required this.text});

  @override
  Widget build(BuildContext context) => Align(
        alignment: ai ? Alignment.centerLeft : Alignment.centerRight,
        child: Container(
          margin: const EdgeInsets.only(bottom: 10),
          padding: const EdgeInsets.all(12),
          constraints:
              BoxConstraints(maxWidth: MediaQuery.sizeOf(context).width * .82),
          decoration: BoxDecoration(
              color: ai
                  ? Theme.of(context).colorScheme.surfaceContainerHighest
                  : Theme.of(context).colorScheme.primaryContainer,
              borderRadius: BorderRadius.circular(14)),
          child: Text(text),
        ),
      );
}

class _TrainingHistoryScreen extends StatefulWidget {
  final List<Map<String, dynamic>> questions;
  final Future<void> Function(int questionId, String answer) onSave;

  const _TrainingHistoryScreen({required this.questions, required this.onSave});

  @override
  State<_TrainingHistoryScreen> createState() => _TrainingHistoryScreenState();
}

class _TrainingHistoryScreenState extends State<_TrainingHistoryScreen> {
  late final List<Map<String, dynamic>> _questions = widget.questions
      .where((item) => item['answer'] != null)
      .map((item) => Map<String, dynamic>.from(item))
      .toList();
  int? _savingId;

  Future<void> _edit(Map<String, dynamic> question) async {
    final answer = Map<String, dynamic>.from(question['answer'] as Map? ?? {});
    final controller =
        TextEditingController(text: answer['answer_text']?.toString() ?? '');
    final updated = await showDialog<String>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Edit training answer'),
        content: TextField(
          controller: controller,
          autofocus: true,
          minLines: 4,
          maxLines: 10,
          decoration: const InputDecoration(border: OutlineInputBorder()),
        ),
        actions: [
          TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('Cancel')),
          FilledButton(
            onPressed: () {
              final value = controller.text.trim();
              if (value.isNotEmpty) Navigator.pop(dialogContext, value);
            },
            child: const Text('Save'),
          ),
        ],
      ),
    );
    controller.dispose();
    if (updated == null) return;
    final id = question['id'] as int;
    setState(() => _savingId = id);
    try {
      await widget.onSave(id, updated);
      if (!mounted) return;
      setState(() {
        question['answer'] = {
          ...answer,
          'answer_text': updated,
          'answer_json': null
        };
      });
      ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Training answer updated.')));
    } finally {
      if (mounted) setState(() => _savingId = null);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: const Text('Training History')),
        body: _questions.isEmpty
            ? const Center(child: Text('No answered training questions yet.'))
            : ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: _questions.length,
                separatorBuilder: (_, __) => const SizedBox(height: 12),
                itemBuilder: (context, index) {
                  final question = _questions[index];
                  final answer = Map<String, dynamic>.from(
                      question['answer'] as Map? ?? {});
                  final skipped = Map<String, dynamic>.from(
                          answer['answer_json'] as Map? ?? {})['skipped'] ==
                      true;
                  return Card(
                    child: Padding(
                      padding: const EdgeInsets.all(14),
                      child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(question['question']?.toString() ?? '',
                                style: const TextStyle(
                                    fontWeight: FontWeight.w700)),
                            const SizedBox(height: 8),
                            Text(skipped
                                ? 'Skipped'
                                : (answer['answer_text']?.toString() ?? '')),
                            const SizedBox(height: 8),
                            Align(
                              alignment: Alignment.centerRight,
                              child: TextButton.icon(
                                onPressed: skipped || _savingId != null
                                    ? null
                                    : () => _edit(question),
                                icon: _savingId == question['id']
                                    ? const SizedBox.square(
                                        dimension: 16,
                                        child: CircularProgressIndicator(
                                            strokeWidth: 2))
                                    : const Icon(Icons.edit_outlined),
                                label: const Text('Edit'),
                              ),
                            ),
                          ]),
                    ),
                  );
                },
              ),
      );
}
